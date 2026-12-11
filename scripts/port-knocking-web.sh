#!/bin/bash
set -euo pipefail

command -v nft >/dev/null || { apt-get update; apt-get install -y nftables; }

copiaWeb="/root/web-knock-backup-$(date +%Y%m%d-%H%M%S)"
install -d -m 700 "$copiaWeb" /etc/web-knock
nft list ruleset > "$copiaWeb/firewall.nft"
cp -a /etc/web-knock "$copiaWeb/config"
if [ -f /etc/systemd/system/web-knock.service ]; then
    cp -a /etc/systemd/system/web-knock.service "$copiaWeb/"
fi
if [ -f /usr/local/sbin/web-knock-firewall ]; then
    cp -a /usr/local/sbin/web-knock-firewall "$copiaWeb/"
fi

cat > /etc/web-knock/regras-navegador.nft <<'REGRAS'
table inet web_knock {
    set etapa1 { type ipv4_addr; flags dynamic,timeout; timeout 60s; size 65536; }
    set etapa2 { type ipv4_addr; flags dynamic,timeout; timeout 60s; size 65536; }
    set liberados { type ipv4_addr; flags dynamic,timeout; timeout 600s; size 65536; }

    chain entrada {
        type filter hook input priority -10; policy accept;
        iifname "lo" accept

        meta nfproto ipv4 tcp dport 6767 tcp flags & (syn | ack) == syn update @etapa1 { ip saddr timeout 60s } counter
        ip saddr @etapa1 tcp dport 1507 tcp flags & (syn | ack) == syn update @etapa2 { ip saddr timeout 60s } counter
        ip saddr @etapa1 ip saddr @etapa2 tcp dport 9898 tcp flags & (syn | ack) == syn update @liberados { ip saddr timeout 600s } counter

        tcp dport { 6767, 1507, 9898 } reject with tcp reset
        tcp dport { 80, 443 } ip saddr @liberados accept
        tcp dport { 80, 443 } counter drop
        udp dport 443 counter drop
    }
}
REGRAS

nft add table inet web_knock
cat > /etc/web-knock/validar-navegador.nft <<'REGRAS'
delete table inet web_knock
include "/etc/web-knock/regras-navegador.nft"
REGRAS
nft -c -f /etc/web-knock/validar-navegador.nft

cat > /usr/local/sbin/web-knock-firewall <<'SCRIPT'
#!/bin/sh
set -eu
/usr/sbin/nft add table inet web_knock
/usr/sbin/nft -f - <<'REGRAS'
delete table inet web_knock
include "/etc/web-knock/regras.nft"
REGRAS
SCRIPT
chmod 700 /usr/local/sbin/web-knock-firewall

systemctl stop web-knock.service 2>/dev/null || true
systemctl disable --now knockd 2>/dev/null || true
install -m 600 /etc/web-knock/regras-navegador.nft /etc/web-knock/regras.nft

cat > /etc/systemd/system/web-knock.service <<'CONFIG'
[Unit]
Description=Port knocking web com tolerancia a repeticoes
After=nftables.service
Before=apache2.service

[Service]
Type=oneshot
RemainAfterExit=yes
ExecStart=/usr/local/sbin/web-knock-firewall
ExecReload=/usr/local/sbin/web-knock-firewall

[Install]
WantedBy=multi-user.target
CONFIG

systemctl daemon-reload
systemctl enable web-knock.service
systemctl start web-knock.service
systemctl --no-pager --full status web-knock.service
nft list table inet web_knock
printf '\nCopia anterior salva em: %s\n' "$copiaWeb"
