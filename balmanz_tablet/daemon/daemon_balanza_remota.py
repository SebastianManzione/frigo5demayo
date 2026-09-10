#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
==============================================================================
 DAEMON DE TRANSMISIÓN DE BALANZA REMOTA - BALMANZ TABLET
 Frigorífico 5 de Mayo
==============================================================================
 Lee el peso de la balanza conectada al puerto serie (COM) de esta PC y lo
 transmite en tiempo real por HTTP al servidor central (frigoserver) para que
 la tablet pueda leerlo instantáneamente desde la red WiFi.
"""

import json
import os
import sys
import time
import urllib.request
import urllib.error

try:
    import serial
    from serial.tools import list_ports
except ImportError:
    print("\n[ERROR] El módulo 'pyserial' no está instalado.")
    print("        Instálalo ejecutando: pip install pyserial\n")
    input("Presiona ENTER para salir...")
    sys.exit(1)

# Determinar directorio base del script/ejecutable
if getattr(sys, 'frozen', False):
    BASE_DIR = os.path.dirname(os.path.abspath(sys.executable))
else:
    BASE_DIR = os.path.dirname(os.path.abspath(__file__))

CONFIG_PATH = os.path.join(BASE_DIR, "config_balanza_remota.json")

def cargar_config() -> dict:
    defaults = {
        "servidor_url": "http://192.168.192.49/frigo5demayo/api_servidor.php",
        "id_balanza": "1",
        "nombre_balanza": "Balanza Recepción",
        "puerto_com": "COM3",
        "baudrate": 115200,
        "protocolo": "CUORA_MAX_V6.2",
        "data_bits": 8,
        "parity": "none",
        "stop_bits": "1",
        "peso_divisor": 1000.0,
        "intervalo_envio_ms": 100,
        "enviar_solo_al_cambiar": False,
        "debug": False
    }
    if os.path.isfile(CONFIG_PATH):
        try:
            with open(CONFIG_PATH, "r", encoding="utf-8-sig") as f:
                data = json.load(f)
                if isinstance(data, dict):
                    defaults.update(data)
        except Exception as e:
            print(f"[AVISO] Error al leer {CONFIG_PATH}: {e}. Usando valores por defecto.")
    return defaults

PARITY_MAP = {
    "none": serial.PARITY_NONE, "n": serial.PARITY_NONE,
    "even": serial.PARITY_EVEN, "e": serial.PARITY_EVEN,
    "odd": serial.PARITY_ODD,   "o": serial.PARITY_ODD,
}

STOPBITS_MAP = {
    "1": serial.STOPBITS_ONE,
    "1.5": serial.STOPBITS_ONE_POINT_FIVE,
    "2": serial.STOPBITS_TWO,
}

class LectorBalanza:
    def __init__(self, config: dict):
        self.config = config
        self.puerto = str(config.get("puerto_com", "COM3")).strip().upper()
        self.baudrate = int(config.get("baudrate", 115200))
        self.protocolo = str(config.get("protocolo", "CUORA_MAX_V6.2")).strip().upper()
        self.data_bits = int(config.get("data_bits", 8))
        self.parity = PARITY_MAP.get(str(config.get("parity", "none")).lower(), serial.PARITY_NONE)
        self.stop_bits = STOPBITS_MAP.get(str(config.get("stop_bits", "1")), serial.STOPBITS_ONE)
        self.peso_divisor = float(config.get("peso_divisor", 1000.0))
        self.debug = bool(config.get("debug", False))
        self.ser = None

    def conectar(self) -> bool:
        if self.ser and self.ser.is_open:
            try:
                self.ser.close()
            except Exception:
                pass
        try:
            self.ser = serial.Serial(
                port=self.puerto,
                baudrate=self.baudrate,
                bytesize=self.data_bits,
                parity=self.parity,
                stopbits=self.stop_bits,
                timeout=0.25,
                write_timeout=0.25
            )
            self.ser.reset_input_buffer()
            self.ser.reset_output_buffer()
            print(f"[OK] Conectado al puerto {self.puerto} ({self.baudrate} bps, {self.protocolo})")
            return True
        except Exception as e:
            print(f"[ERROR] No se pudo abrir el puerto {self.puerto}: {e}")
            self.ser = None
            return False

    def leer_peso(self) -> dict:
        if not self.ser or not self.ser.is_open:
            if not self.conectar():
                return None

        try:
            if self.protocolo == "CUORA_MAX_V6.2" or "CUORA" in self.protocolo:
                return self._leer_cuora_max()
            elif "SYSTEL" in self.protocolo:
                return self._leer_systel()
            else:
                return self._leer_generica_continuo()
        except Exception as e:
            if self.debug:
                print(f"[DEBUG] Error de lectura: {e}")
            try:
                if self.ser:
                    self.ser.close()
            except Exception:
                pass
            self.ser = None
            return None

    def _leer_cuora_max(self) -> dict:
        # Frame de consulta para Cuora Max v6.2
        frame_solicitud = bytes([0x02, 0x30, 0x31, 0x30, 0x31, 0x03, 0x04])
        self.ser.reset_input_buffer()
        self.ser.write(frame_solicitud)
        time.sleep(0.015)
        raw = self.ser.read(32)
        if not raw:
            # Reintentar con byte ENQ (0x05)
            self.ser.write(bytes([0x05]))
            time.sleep(0.015)
            raw = self.ser.read(32)

        if not raw or len(raw) < 6:
            return None

        if self.debug:
            print(f"[DEBUG RAW] {raw}")

        try:
            # Formato típico Cuora: STX ... peso (5-6 dígitos) ... ETX
            txt = raw.decode('latin-1', errors='ignore')
            # Buscar dígitos consecutivos
            import re
            m = re.search(r'([0-9]{4,7})', txt)
            if m:
                peso_int = int(m.group(1))
                peso_kg = round(peso_int / self.peso_divisor, 3)
                estable = True
                if 'M' in txt or 'U' in txt or '?' in txt:
                    estable = False
                return {
                    "peso_kg": peso_kg,
                    "peso_neto_kg": peso_kg,
                    "estable": estable,
                    "tara": 0.0
                }
        except Exception as e:
            if self.debug:
                print(f"[DEBUG PARSE] {e}")
        return None

    def _leer_systel(self) -> dict:
        self.ser.write(bytes([0x05]))
        time.sleep(0.02)
        line = self.ser.readline().decode('latin-1', errors='ignore').strip()
        if not line:
            raw = self.ser.read(24)
            line = raw.decode('latin-1', errors='ignore').strip()

        if not line:
            return None

        import re
        # Formatos comunes: "ST,GS,+00.000kg" o "00.000"
        estable = "US" not in line and "M" not in line
        m = re.search(r'([+-]?\d+\.?\d*)', line)
        if m:
            val = float(m.group(1))
            if abs(val) > 1000:
                val = val / self.peso_divisor
            return {
                "peso_kg": round(val, 3),
                "peso_neto_kg": round(val, 3),
                "estable": estable,
                "tara": 0.0
            }
        return None

    def _leer_generica_continuo(self) -> dict:
        line = self.ser.readline().decode('latin-1', errors='ignore').strip()
        if not line:
            return None
        import re
        m = re.search(r'([+-]?\d+\.?\d*)', line)
        if m:
            val = float(m.group(1))
            if abs(val) > 1000:
                val = val / self.peso_divisor
            estable = "US" not in line and "M" not in line
            return {
                "peso_kg": round(val, 3),
                "peso_neto_kg": round(val, 3),
                "estable": estable,
                "tara": 0.0
            }
        return None


def enviar_peso_al_servidor(servidor_url: str, payload: dict) -> bool:
    url = f"{servidor_url}?action=guardar_peso_remoto"
    data_bytes = json.dumps(payload, ensure_ascii=False).encode('utf-8')
    req = urllib.request.Request(
        url,
        data=data_bytes,
        headers={"Content-Type": "application/json; charset=utf-8"},
        method="POST"
    )
    try:
        with urllib.request.urlopen(req, timeout=1.8) as resp:
            if resp.status == 200:
                return True
    except Exception as e:
        return False
    return False


def main():
    print("=" * 65)
    print("  BALMANZ - DAEMON DE TRANSMISIÓN DE BALANZA REMOTA")
    print("  Frigorífico 5 de Mayo")
    print("=" * 65)

    config = cargar_config()
    print(f" Servidor URL    : {config.get('servidor_url')}")
    print(f" ID Balanza      : {config.get('id_balanza')} ({config.get('nombre_balanza')})")
    print(f" Puerto COM      : {config.get('puerto_com')}")
    print(f" Baudrate        : {config.get('baudrate')} bps")
    print(f" Protocolo       : {config.get('protocolo')}")
    print("=" * 65)

    lector = LectorBalanza(config)
    servidor_url = str(config.get("servidor_url", "")).strip()
    id_balanza = str(config.get("id_balanza", "1")).strip()
    intervalo_s = max(0.05, min(1.0, float(config.get("intervalo_envio_ms", 100)) / 1000.0))
    enviar_solo_cambio = bool(config.get("enviar_solo_al_cambiar", False))

    import socket
    hostname = socket.gethostname()

    ultimo_peso_enviado = None
    ultimo_estable_enviado = None
    conteo_envios = 0
    errores_servidor = 0

    print("\nIniciando bucle de lectura y transmisión en tiempo real...")
    print("Presiona Ctrl + C para detener.\n")

    while True:
        try:
            datos = lector.leer_peso()
            now_ms = int(round(time.time() * 1000))

            if datos is not None:
                peso_kg = datos["peso_kg"]
                peso_neto = datos["peso_neto_kg"]
                estable = datos["estable"]

                cambio = (ultimo_peso_enviado != peso_neto or ultimo_estable_enviado != estable)

                if not enviar_solo_cambio or cambio:
                    payload = {
                        "id_balanza": id_balanza,
                        "peso_kg": peso_kg,
                        "peso_neto_kg": peso_neto,
                        "estable": estable,
                        "tara": datos.get("tara", 0.0),
                        "pc_origen": hostname,
                        "protocolo": lector.protocolo,
                        "puerto": lector.puerto,
                        "timestamp_ms": now_ms
                    }

                    ok = enviar_peso_al_servidor(servidor_url, payload)
                    if ok:
                        conteo_envios += 1
                        errores_servidor = 0
                        status_est = "ESTABLE" if estable else "EN MOVIMIENTO"
                        color_code = "\033[92m" if estable else "\033[93m"
                        end_color = "\033[0m"
                        sys.stdout.write(
                            f"\r[{time.strftime('%H:%M:%S')}] PESO: {peso_neto:06.3f} kg | {status_est:<13} | Envíos: {conteo_envios} -> Servidor OK  "
                        )
                        sys.stdout.flush()
                        ultimo_peso_enviado = peso_neto
                        ultimo_estable_enviado = estable
                    else:
                        errores_servidor += 1
                        sys.stdout.write(
                            f"\r[{time.strftime('%H:%M:%S')}] PESO: {peso_neto:06.3f} kg | Error al conectar con servidor ({servidor_url}) [x{errores_servidor}]   "
                        )
                        sys.stdout.flush()
            else:
                sys.stdout.write(
                    f"\r[{time.strftime('%H:%M:%S')}] Buscando balanza en {lector.puerto}...                                      "
                )
                sys.stdout.flush()
                time.sleep(0.5)

            time.sleep(intervalo_s)

        except KeyboardInterrupt:
            print("\n\n[INFO] Detenido por el usuario.")
            break
        except Exception as e:
            print(f"\n[ERROR INESPERADO] {e}")
            time.sleep(1.0)


if __name__ == "__main__":
    main()
