<?php
/**
 * Herramientas OpenSSL para AFIP / WSFE
 * -------------------------------------
 * Requisitos: PHP con extensión OpenSSL habilitada.
 *
 * Funciones:
 *  - openssl_set_windows_conf()
 *  - openssl_generate_key()
 *  - openssl_generate_csr()
 *  - openssl_verify_pair()
 *  - openssl_cert_info()
 *  - openssl_export_pkcs12()   // <- corregido
 *  - openssl_fix_pem()
 *  - openssl_readable_error()
 */

declare(strict_types=1);

function openssl_set_windows_conf(): void {
  if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    if (!getenv('OPENSSL_CONF')) {
      @putenv('OPENSSL_CONF=C:\\xampp\\apache\\bin\\openssl.cnf');
    }
  }
}

function openssl_readable_error(): string {
  $errs = [];
  while ($e = openssl_error_string()) { $errs[] = $e; }
  return $errs ? implode(' | ', $errs) : '—';
}

/**
 * Genera una clave privada RSA (PEM).
 */
function openssl_generate_key(string $keyPath, int $bits = 2048, string $pass = ''): void {
  openssl_set_windows_conf();

  $config = [
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'private_key_bits' => $bits,
  ];
  $res = openssl_pkey_new($config);
  if (!$res) {
    throw new RuntimeException("No se pudo generar la clave privada. OpenSSL: ".openssl_readable_error());
  }

  $keyOut = '';
  $ok = $pass !== ''
    ? openssl_pkey_export($res, $keyOut, $pass)
    : openssl_pkey_export($res, $keyOut);
  if (!$ok) {
    throw new RuntimeException("No se pudo exportar la key. OpenSSL: ".openssl_readable_error());
  }

  if (@file_put_contents($keyPath, $keyOut) === false) {
    throw new RuntimeException("No se pudo escribir la key en: {$keyPath}");
  }
}

/**
 * Genera un CSR (PEM) a partir de una clave privada existente.
 * $dn ej:
 *  ['C'=>'AR','ST'=>'Buenos Aires','L'=>'CABA','O'=>'MiEmpresa','CN'=>'CUIT_20333982987','emailAddress'=>'facturacion@miempresa.com']
 */
function openssl_generate_csr(string $keyPath, string $csrPath, array $dn, string $pass = ''): void {
  openssl_set_windows_conf();

  $key = @file_get_contents($keyPath);
  if ($key === false) throw new RuntimeException("No se pudo leer KEY: {$keyPath}");

  $pkey = @openssl_pkey_get_private($key, $pass);
  if (!$pkey) throw new RuntimeException("KEY inválida o pass incorrecta. OpenSSL: ".openssl_readable_error());

  $csr = @openssl_csr_new($dn, $pkey, ['digest_alg'=>'sha256','private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
  if (!$csr) throw new RuntimeException("No se pudo crear el CSR. OpenSSL: ".openssl_readable_error());

  $csrOut = '';
  if (!openssl_csr_export($csr, $csrOut)) {
    throw new RuntimeException("No se pudo exportar el CSR. OpenSSL: ".openssl_readable_error());
  }

  if (@file_put_contents($csrPath, $csrOut) === false) {
    throw new RuntimeException("No se pudo escribir CSR: {$csrPath}");
  }
}

/**
 * Verifica que CERT y KEY correspondan al mismo par (modulus).
 */
function openssl_verify_pair(string $certPath, string $keyPath, string $keyPass = ''): bool {
  openssl_set_windows_conf();

  $certPem = @file_get_contents($certPath);
  $keyPem  = @file_get_contents($keyPath);
  if ($certPem === false) throw new RuntimeException("No se pudo leer CERT: {$certPath}");
  if ($keyPem  === false) throw new RuntimeException("No se pudo leer KEY: {$keyPath}");

  $x509 = @openssl_x509_read($certPem);
  if (!$x509) throw new RuntimeException("CERT inválido. OpenSSL: ".openssl_readable_error());

  $pub  = @openssl_pkey_get_public($x509);
  $pri  = @openssl_pkey_get_private($keyPem, $keyPass);
  if (!$pub || !$pri) throw new RuntimeException("No se pudo abrir CERT o KEY. OpenSSL: ".openssl_readable_error());

  $pubInfo = @openssl_pkey_get_details($pub);
  $priInfo = @openssl_pkey_get_details($pri);
  if (!$pubInfo || !$priInfo || empty($pubInfo['rsa']['n']) || empty($priInfo['rsa']['n'])) {
    throw new RuntimeException("Claves no RSA o sin modulus disponible.");
  }
  return bin2hex($pubInfo['rsa']['n']) === bin2hex($priInfo['rsa']['n']);
}

/**
 * Devuelve info legible del certificado.
 */
function openssl_cert_info(string $certPath): array {
  openssl_set_windows_conf();
  $pem = @file_get_contents($certPath);
  if ($pem === false) throw new RuntimeException("No se pudo leer CERT: {$certPath}");

  $x = @openssl_x509_parse($pem, false);
  if ($x === false) throw new RuntimeException("No se pudo parsear CERT. OpenSSL: ".openssl_readable_error());

  return [
    'subject'         => $x['subject']    ?? [],
    'issuer'          => $x['issuer']     ?? [],
    'serial'          => (string)($x['serialNumberHex'] ?? ($x['serialNumber'] ?? '')),
    'validFrom'       => isset($x['validFrom_time_t']) ? gmdate('c', (int)$x['validFrom_time_t']) : '',
    'validTo'         => isset($x['validTo_time_t'])   ? gmdate('c', (int)$x['validTo_time_t'])   : '',
    'signatureTypeSN' => $x['signatureTypeSN'] ?? '',
    'extensions'      => $x['extensions'] ?? [],
  ];
}

/**
 * Exporta un PKCS#12 (.p12) con cert+key (+ cadena opcional).
 * FIRMA CORREGIDA: usa la firma oficial de PHP, sin unpacking.
 *
 *   bool openssl_pkcs12_export_to_file(
 *     OpenSSLCertificate|string $x509,
 *     string $filename,
 *     OpenSSLAsymmetricKey|OpenSSLCertificate|array|string $priv_key,
 *     string $pass,
 *     array $args = []
 *   )
 *
 * En $args podés pasar:
 *   - 'friendly_name' => 'AFIP Cert'
 *   - 'extracerts'    => <cadena PEM intermedia> (opcional)
 */
function openssl_export_pkcs12(
  string $certPath,
  string $keyPath,
  string $p12Path,
  string $p12Pass = '',
  string $keyPass = '',
  ?string $extraChainPem = null
): void {
  openssl_set_windows_conf();

  $certPem = @file_get_contents($certPath);
  $keyPem  = @file_get_contents($keyPath);
  if ($certPem === false || $keyPem === false) {
    throw new RuntimeException("No se pudo leer CERT o KEY.");
  }

  $x509 = @openssl_x509_read($certPem);
  $pkey = @openssl_pkey_get_private($keyPem, $keyPass);
  if (!$x509 || !$pkey) throw new RuntimeException("CERT o KEY inválidos. OpenSSL: ".openssl_readable_error());

  // Armar args según la firma oficial (sin argument unpacking).
  $args = ['friendly_name' => 'AFIP Cert'];
  if ($extraChainPem) {
    $args['extracerts'] = $extraChainPem; // cadena intermedia (opcional)
  }

  $ok = @openssl_pkcs12_export_to_file($x509, $p12Path, $pkey, $p12Pass, $args);
  if (!$ok) {
    throw new RuntimeException("No se pudo exportar PKCS#12. OpenSSL: ".openssl_readable_error());
  }
}

/**
 * Normaliza saltos de línea CRLF/LF y bloques PEM.
 */
function openssl_fix_pem(string $pemContent): string {
  $txt = preg_replace("/\r\n?/", "\n", $pemContent ?? '');
  $txt = preg_replace("/\n{3,}/", "\n\n", $txt);
  return $txt;
}
