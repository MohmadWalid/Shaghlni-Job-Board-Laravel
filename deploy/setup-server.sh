#!/usr/bin/env bash
# Run ONCE on a fresh Oracle Cloud Ubuntu VM:  bash setup-server.sh
# Opens ports 80/443 in the VM firewall, installs Docker, and sets up a daily database backup.
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

DEPLOY_DIR="$(cd "$(dirname "$0")" && pwd)"

echo "==> 1/4 Updating system"
sudo -E apt-get update -y
sudo -E apt-get upgrade -y

echo "==> 2/4 Opening ports 80 and 443 in the VM firewall"
# Oracle's Ubuntu images block everything except SSH (iptables REJECT rule).
# This runs BEFORE Docker is installed, so only our two rules get saved (not Docker's own rules).
echo iptables-persistent iptables-persistent/autosave_v4 boolean false | sudo debconf-set-selections
echo iptables-persistent iptables-persistent/autosave_v6 boolean false | sudo debconf-set-selections
sudo -E apt-get install -y iptables-persistent netfilter-persistent
for PORT in 80 443; do
  if ! sudo iptables -C INPUT -p tcp --dport "$PORT" -m conntrack --ctstate NEW -j ACCEPT 2>/dev/null; then
    sudo iptables -I INPUT 1 -p tcp --dport "$PORT" -m conntrack --ctstate NEW -j ACCEPT
  fi
done
if ! command -v docker >/dev/null 2>&1; then
  sudo netfilter-persistent save
else
  echo "   (Docker is already installed: rules added for now, but NOT saved, to avoid saving Docker's rules."
  echo "    If ports close after a reboot, run this script on a fresh VM or edit /etc/iptables/rules.v4.)"
fi

echo "==> 3/4 Installing Docker"
if ! command -v docker >/dev/null 2>&1; then
  curl -fsSL https://get.docker.com | sudo sh
fi
sudo usermod -aG docker "$USER"

echo "==> 4/4 Daily database backup at 03:00"
chmod +x "$DEPLOY_DIR"/*.sh
mkdir -p "$HOME/backups"
CRON_LINE="0 3 * * * $DEPLOY_DIR/backup.sh >> $HOME/backups/backup.log 2>&1"
( crontab -l 2>/dev/null | grep -v "$DEPLOY_DIR/backup.sh" || true ; echo "$CRON_LINE" ) | crontab -

echo
echo "Done."
echo "REMINDER: ports 80 and 443 must ALSO be open in the Oracle Console"
echo "          (VCN -> Security Lists -> Default Security List -> Add Ingress Rules)."
echo "NEXT: log out and log in again (so Docker works without sudo), then run:"
echo "  cd $DEPLOY_DIR && ./make-env.sh"
