#!/usr/bin/env python3
"""
Balanza CUORA MAX V6.2 - Daemon de lectura continua

Mantiene el puerto COM abierto de forma permanente y escribe el peso
en un archivo JSON cada ~80ms para que PHP lo lea al instante,
sin tener que lanzar un proceso powershell.exe por cada request.

Uso: python balanza_daemon.py [PUERTO] [BALANZA_NUMERO] [BAUDRATE] [DATABITS] [PARITY] [STOPBITS] [PESO_DIVISOR]
    Ej: python balanza_daemon.py COM3 1 115200 8 none 1
    Ej: python balanza_daemon.py COM5 2 9600 7 even 1
    Ej: python balanza_daemon.py COM5 2 9600 8 none 1 10
"""

import json
import os
import sys
import time


def _bootstrap_log(message: str) -> None:
    try:
        if getattr(sys, 'frozen', False):
            this_dir = os.path.dirname(os.path.abspath(sys.executable))
        else:
            this_dir = os.path.dirname(os.path.abspath(__file__))
        log_path = os.path.join(this_dir, "tmp_balanza_daemon_bootstrap.log")
        ts = time.strftime("%Y-%m-%d %H:%M:%S")
        with open(log_path, "a", encoding="utf-8") as fh:
            fh.write(f"[{ts}] {message}\n")
    except Exception:
        pass


try:
    import serial  # pyserial
    from serial.tools import list_ports
except Exception as exc:
    _bootstrap_log(f"ERROR importando serial: {type(exc).__name__}: {exc}")
    raise

# ─── Configuración ──────────────────────────────────────────────────────────
DEFAULT_BAUDRATE = 115200
DEFAULT_DATABITS = 8
DEFAULT_PARITY   = "none"
DEFAULT_STOPBITS = "1"
DEFAULT_PESO_DIVISOR = 1000.0
INTERVAL_S     = 0.08   # 80ms entre lecturas de balanza
READ_WAIT_S    = 0.015  # 15ms pausa después de enviar frame (balanza responde en <5ms)
ERROR_WAIT_S   = 3.0    # esperar 3s antes de reconectar tras error serial
MAX_PESO_KG    = 60.0   # rechazar pesos absurdos por frame corrupto
MAX_SALTO_KG   = 8.0    # salto máximo instantáneo aceptado sin confirmación

PARITY_MAP = {
    "none": serial.PARITY_NONE,
    "n": serial.PARITY_NONE,
    "even": serial.PARITY_EVEN,
    "e": serial.PARITY_EVEN,
    "odd": serial.PARITY_ODD,
    "o": serial.PARITY_ODD,
    "mark": serial.PARITY_MARK,
    "m": serial.PARITY_MARK,
    "space": serial.PARITY_SPACE,
    "s": serial.PARITY_SPACE,
}

STOPBITS_MAP = {
    "1": serial.STOPBITS_ONE,
    "1.5": serial.STOPBITS_ONE_POINT_FIVE,
    "2": serial.STOPBITS_TWO,
}

# Con PyInstaller --onefile, __file__ apunta a carpeta temporal (_MEI...).
# Para que PHP encuentre el cache, usar siempre el directorio del ejecutable
# cuando está "frozen".
if getattr(sys, 'frozen', False):
    _THIS_DIR = os.path.dirname(os.path.abspath(sys.executable))
else:
    _THIS_DIR = os.path.dirname(os.path.abspath(__file__))


def _cargar_config_local() -> dict:
    cfg_path = os.path.join(_THIS_DIR, "config_servidor.local.json")
    try:
        with open(cfg_path, "r", encoding="utf-8-sig") as f:
            data = json.load(f)
            return data if isinstance(data, dict) else {}
    except Exception:
        return {}


def _resolver_balanza_numero() -> int:
    if len(sys.argv) > 2:
        try:
            return int(sys.argv[2])
        except Exception:
            pass

    cfg = _cargar_config_local()
    try:
        return int(cfg.get("balanza_numero", 1))
    except Exception:
        return 1


def _resolver_puerto() -> str:
    # 1) argumento CLI tiene prioridad
    if len(sys.argv) > 1 and str(sys.argv[1]).strip():
        return str(sys.argv[1]).strip().upper()

    # 2) puertos configurados en config_servidor.local.json (primario + secundario)
    cfg = _cargar_config_local()
    puerto_cfg = str(cfg.get("balanza_puerto", "")).strip().upper()
    puerto_secundario_cfg = str(cfg.get("balanza_puerto_secundario", "")).strip().upper()

    candidatos_cfg = []
    if puerto_cfg:
        candidatos_cfg.append(puerto_cfg)
    if puerto_secundario_cfg and puerto_secundario_cfg not in candidatos_cfg:
        candidatos_cfg.append(puerto_secundario_cfg)

    # 3) validar existencia de puertos configurados
    disponibles = {p.device.upper() for p in list_ports.comports() if p.device}
    for candidato in candidatos_cfg:
        if candidato in disponibles:
            return candidato

    # 4) fallback: primer COM disponible
    if disponibles:
        return sorted(disponibles)[0]

    # 5) fallback final
    return "COM3"


def _resolver_baudrate() -> int:
    if len(sys.argv) > 3:
        try:
            baud = int(sys.argv[3])
            if baud > 0:
                return baud
        except Exception:
            pass

    cfg = _cargar_config_local()
    try:
        baud = int(cfg.get("balanza_baudrate", DEFAULT_BAUDRATE))
        if baud > 0:
            return baud
    except Exception:
        pass

    return DEFAULT_BAUDRATE


def _resolver_data_bits() -> int:
    if len(sys.argv) > 4:
        try:
            bits = int(sys.argv[4])
            if bits in (7, 8):
                return bits
        except Exception:
            pass

    cfg = _cargar_config_local()
    try:
        bits = int(cfg.get("balanza_data_bits", DEFAULT_DATABITS))
        if bits in (7, 8):
            return bits
    except Exception:
        pass

    return DEFAULT_DATABITS


def _resolver_parity() -> str:
    if len(sys.argv) > 5:
        cli = str(sys.argv[5]).strip().lower()
        if cli in PARITY_MAP:
            return cli

    cfg = _cargar_config_local()
    cfg_val = str(cfg.get("balanza_parity", DEFAULT_PARITY)).strip().lower()
    if cfg_val in PARITY_MAP:
        return cfg_val

    return DEFAULT_PARITY


def _resolver_stop_bits() -> str:
    if len(sys.argv) > 6:
        cli = str(sys.argv[6]).strip()
        if cli in STOPBITS_MAP:
            return cli

    cfg = _cargar_config_local()
    cfg_val = str(cfg.get("balanza_stop_bits", DEFAULT_STOPBITS)).strip()
    if cfg_val in STOPBITS_MAP:
        return cfg_val

    return DEFAULT_STOPBITS


def _resolver_peso_divisor() -> float:
    if len(sys.argv) > 7:
        try:
            val = float(str(sys.argv[7]).replace(",", "."))
            if val > 0:
                return val
        except Exception:
            pass

    cfg = _cargar_config_local()
    key_por_balanza = f"balanza_peso_divisor_b{BALANZA_NUMERO}"
    try:
        val = float(str(cfg.get(key_por_balanza, "")).replace(",", "."))
        if val > 0:
            return val
    except Exception:
        pass

    try:
        val = float(str(cfg.get("balanza_peso_divisor", DEFAULT_PESO_DIVISOR)).replace(",", "."))
        if val > 0:
            return val
    except Exception:
        pass

    return DEFAULT_PESO_DIVISOR


BALANZA_NUMERO = _resolver_balanza_numero()
PUERTO         = _resolver_puerto()
BAUDRATE       = _resolver_baudrate()
DATABITS       = _resolver_data_bits()
PARITY         = _resolver_parity()
STOPBITS       = _resolver_stop_bits()
PESO_DIVISOR   = _resolver_peso_divisor()

# Recalcular rutas dependientes del número de balanza
CACHE_FILE = os.path.join(_THIS_DIR, f"tmp_peso_cache_b{BALANZA_NUMERO}.json")
LOG_FILE   = os.path.join(_THIS_DIR, f"tmp_balanza_daemon_b{BALANZA_NUMERO}.log")

# ─── Protocolo CUORA MAX V6.2 ────────────────────────────────────────────────
DIR_BROADCAST      = 0x00
FUNC_PESO          = 0x01
FUNC_FIRMA_DIGITAL = 0x02


def build_frame(func: int) -> bytes:
    frame = [DIR_BROADCAST, func]
    crc = 0
    for b in frame:
        crc ^= b
    frame.append(crc)
    return bytes(frame)


FRAME_PESO  = build_frame(FUNC_PESO)
FRAME_FIRMA = build_frame(FUNC_FIRMA_DIGITAL)


def collect_response(port: serial.Serial) -> list:
    """Espera READ_WAIT_S y luego lee todo lo que haya en el buffer."""
    time.sleep(READ_WAIT_S)
    buf = bytearray()
    # Hasta 3 intentos de vaciado del buffer con 5ms entre cada uno
    for _ in range(3):
        waiting = port.in_waiting
        if waiting > 0:
            buf.extend(port.read(waiting))
        if buf:
            time.sleep(0.005)
    return list(buf)


def parse_peso(resp: list) -> dict | None:
    if len(resp) < 14:
        return None

    # Buscar offset del campo PESO: priorizar offset estándar=2 y luego scan.
    peso_offset = None
    candidatos = [2]
    for off in range(1, len(resp) - 5):
        if off != 2:
            candidatos.append(off)

    for off in candidatos:
        if all(0x30 <= resp[off + i] <= 0x39 for i in range(6)):
            peso_offset = off
            break

    if peso_offset is None:
        return None

    peso_gramos = int(''.join(chr(b) for b in resp[peso_offset:peso_offset + 6]))

    # Byte de estabilidad (puede haber un separador CR/LF antes)
    estable_idx = peso_offset + 6
    if estable_idx >= len(resp):
        return None

    raw_stable = resp[estable_idx]
    if raw_stable in (0x0A, 0x0D):  # saltar separador
        estable_idx += 1
        raw_stable = resp[estable_idx] if estable_idx < len(resp) else 0

    stable_char = chr(raw_stable)
    if stable_char in ('i', 'I', 'm', 'M', '1'):
        estable = False
    elif stable_char in ('e', 'E', 'o', 'O', '0', ' '):
        estable = True
    else:
        estable = peso_gramos > 0  # byte desconocido: aceptar si hay peso

    # Tara (6 bytes ASCII dígito)
    tara_offset = estable_idx + 1
    tara_gramos = 0
    if tara_offset + 6 <= len(resp):
        tara_str = ''
        for i in range(6):
            c = resp[tara_offset + i]
            tara_str += chr(c) if 0x30 <= c <= 0x39 else '0'
        tara_gramos = int(tara_str)

    peso_kg      = round(peso_gramos / PESO_DIVISOR, 3)
    tara_kg      = round(tara_gramos / PESO_DIVISOR, 3)
    peso_neto_kg = round(peso_kg - tara_kg, 3)

    if peso_kg < 0 or peso_neto_kg < 0:
        return None

    if peso_kg > MAX_PESO_KG or peso_neto_kg > MAX_PESO_KG:
        return None

    return {
        "peso_kg":        peso_kg,
        "peso_neto_kg":   peso_neto_kg,
        "estable":        estable,
        "balanza_numero": BALANZA_NUMERO,
    }


def write_cache(payload: dict) -> None:
    """Escribe el cache en el formato exacto que PHP espera (escritura atómica)."""
    wrapper = {
        "timestamp_ms": int(time.time() * 1000),
        "payload": payload,
    }
    tmp = CACHE_FILE + ".tmp"
    with open(tmp, "w", encoding="ascii") as f:
        json.dump(wrapper, f, separators=(",", ":"))
    os.replace(tmp, CACHE_FILE)  # rename atómico: evita que PHP lea archivo incompleto


def log(msg: str) -> None:
    ts   = time.strftime("%Y-%m-%d %H:%M:%S")
    line = f"[{ts}] {msg}"
    print(line, flush=True)
    try:
        with open(LOG_FILE, "a", encoding="utf-8") as f:
            f.write(line + "\n")
    except Exception:
        pass


def leer_peso(port: serial.Serial) -> dict | None:
    """Lee el peso. Primero directo, luego con firma digital como fallback."""
    # Intento 1: solicitud directa de peso
    port.reset_input_buffer()
    port.write(FRAME_PESO)
    resp = collect_response(port)
    if len(resp) >= 14:
        resultado = parse_peso(resp)
        if resultado is not None:
            return resultado

    # Intento 2: activar con firma digital, luego pedir peso
    port.reset_input_buffer()
    port.write(FRAME_FIRMA)
    collect_response(port)  # descartar respuesta de firma

    port.reset_input_buffer()
    port.write(FRAME_PESO)
    resp2 = collect_response(port)
    if len(resp2) >= 14:
        return parse_peso(resp2)

    return None


def aceptar_lectura(resultado: dict, ultimo_payload: dict | None, ultimo_ok_ts: float, pendiente: dict | None) -> tuple[bool, dict | None, float, dict | None]:
    ahora = time.monotonic()

    if resultado is None:
        return False, ultimo_payload, ultimo_ok_ts, pendiente

    if ultimo_payload is None:
        return True, resultado, ahora, None

    peso_actual = float(resultado.get("peso_neto_kg", 0.0))
    peso_anterior = float(ultimo_payload.get("peso_neto_kg", 0.0))
    delta = abs(peso_actual - peso_anterior)
    edad = ahora - ultimo_ok_ts if ultimo_ok_ts > 0 else 999.0

    # Saltos gigantes de un solo frame suelen ser basura. Pedir 2 lecturas consecutivas.
    if delta > MAX_SALTO_KG and edad < 2.0:
        if (
            pendiente is not None
            and abs(float(pendiente.get("peso_neto_kg", 0.0)) - peso_actual) < 0.001
            and bool(pendiente.get("estable")) == bool(resultado.get("estable"))
        ):
            return True, resultado, ahora, None

        return False, ultimo_payload, ultimo_ok_ts, resultado

    return True, resultado, ahora, None


def main() -> None:
    log(
        "BalanzaDaemon iniciando | "
        f"Puerto: {PUERTO} | Baud: {BAUDRATE} | "
        f"Frame: {DATABITS}{PARITY[:1].upper()}{STOPBITS} | Divisor: {PESO_DIVISOR:g}"
    )
    cfg = _cargar_config_local()
    puerto_cfg = str(cfg.get("balanza_puerto", "")).strip().upper()
    puerto_sec_cfg = str(cfg.get("balanza_puerto_secundario", "")).strip().upper()
    if puerto_cfg or puerto_sec_cfg:
        log(f"Puertos configurados | primario: {puerto_cfg or '-'} | secundario: {puerto_sec_cfg or '-'}")
    log(f"Cache: {CACHE_FILE}")
    log(f"Intervalo: {int(INTERVAL_S * 1000)}ms")

    while True:
        try:
            with serial.Serial(
                port=PUERTO,
                baudrate=BAUDRATE,
                bytesize=serial.SEVENBITS if DATABITS == 7 else serial.EIGHTBITS,
                parity=PARITY_MAP[PARITY],
                stopbits=STOPBITS_MAP[STOPBITS],
                timeout=0.1,
                write_timeout=0.5,
            ) as port:
                log(f"Puerto {PUERTO} abierto OK — leyendo...")
                errores_consecutivos = 0
                ultimo_payload = None
                ultimo_ok_ts = 0.0
                pendiente = None

                while True:
                    t0 = time.monotonic()

                    resultado = leer_peso(port)

                    aceptar, ultimo_payload, ultimo_ok_ts, pendiente = aceptar_lectura(
                        resultado,
                        ultimo_payload,
                        ultimo_ok_ts,
                        pendiente,
                    )

                    if aceptar and ultimo_payload is not None:
                        write_cache(ultimo_payload)
                        errores_consecutivos = 0
                    elif resultado is not None:
                        log(
                            "WARN: lectura descartada por salto improbable "
                            f"({ultimo_payload.get('peso_neto_kg', 0) if ultimo_payload else 0:.3f} -> {resultado.get('peso_neto_kg', 0):.3f})"
                        )
                    else:
                        errores_consecutivos += 1
                        if errores_consecutivos == 5:
                            log(f"WARN: {errores_consecutivos} lecturas fallidas consecutivas")
                        elif errores_consecutivos % 50 == 0:
                            log(f"WARN: {errores_consecutivos} lecturas fallidas consecutivas")

                    elapsed   = time.monotonic() - t0
                    sleep_rem = max(0.0, INTERVAL_S - elapsed)
                    time.sleep(sleep_rem)

        except serial.SerialException as e:
            log(f"Error serial: {e} — reintentando en {ERROR_WAIT_S:.0f}s")
            time.sleep(ERROR_WAIT_S)
        except KeyboardInterrupt:
            log("Detenido por usuario")
            break
        except Exception as e:
            log(f"Error inesperado: {type(e).__name__}: {e} — reintentando en {ERROR_WAIT_S:.0f}s")
            time.sleep(ERROR_WAIT_S)

    log("BalanzaDaemon terminado")


if __name__ == "__main__":
    main()
