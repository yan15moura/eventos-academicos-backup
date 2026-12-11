#!/bin/bash
set -euo pipefail

apt-get update
apt-get install -y certbot python3-certbot-apache
apache2ctl configtest
nft list chain inet web_knock entrada >/dev/null

copiaApache=$(mktemp -d /root/apache-antes-https.XXXXXX)
cp -a /etc/apache2 "$copiaApache/"

cat > /usr/local/sbin/eventos-acme-fechar <<'HOOK'
#!/bin/bash
set -u
while read -r regra; do
    nft delete rule inet web_knock entrada handle "$regra" || true
done < <(nft -a list chain inet web_knock entrada 2>/dev/null | awk '/comment "certbot-eventos-http01"/ {print $NF}')
systemctl start apache2
HOOK

cat > /usr/local/sbin/eventos-acme-abrir <<'HOOK'
#!/bin/bash
set -euo pipefail
nft list chain inet web_knock entrada >/dev/null
systemctl stop apache2
trap '/usr/local/sbin/eventos-acme-fechar' EXIT
nft insert rule inet web_knock entrada tcp dport 80 accept comment '"certbot-eventos-http01"'
trap - EXIT
HOOK

chmod 700 /usr/local/sbin/eventos-acme-abrir /usr/local/sbin/eventos-acme-fechar
trap '/usr/local/sbin/eventos-acme-fechar' EXIT

certbot certonly --standalone --preferred-challenges http \
    --cert-name trabpraticaprog.aureacorp.com.br \
    --pre-hook /usr/local/sbin/eventos-acme-abrir \
    --post-hook /usr/local/sbin/eventos-acme-fechar \
    -d trabpraticaprog.aureacorp.com.br

/usr/local/sbin/eventos-acme-fechar
trap - EXIT

certbot install --installer apache --redirect \
    --cert-name trabpraticaprog.aureacorp.com.br

apache2ctl configtest
systemctl reload apache2
systemctl enable --now certbot.timer
certbot renew --cert-name trabpraticaprog.aureacorp.com.br --dry-run
certbot certificates
printf '\nCopia anterior do Apache: %s\n' "$copiaApache"
