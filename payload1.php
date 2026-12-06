<?php
// one-shot: create (or reuse) an RSA keypair on this server; print ONLY the public key
$f = '/home/u408967787/.sf_priv.pem';
if (!is_file($f)) {
    $res = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    if (!$res) { echo "ERR_KEYGEN\n"; exit; }
    openssl_pkey_export($res, $priv);
    file_put_contents($f, $priv);
    @chmod($f, 0600);
}
$priv = file_get_contents($f);
$k = openssl_pkey_get_private($priv);
if (!$k) { echo "ERR_PRIVKEY\n"; exit; }
$d = openssl_pkey_get_details($k);
echo "PUBKEY_BEGIN\n" . $d['key'] . "PUBKEY_END\n";
