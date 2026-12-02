#!/usr/bin/env bash
# One-time setup of the Fornex server for GitHub Actions deploys.
# Run as root on the server:   bash server-setup.sh
#
# It installs Node.js 20 + pm2, creates a "deploy" user, prepares
# /var/www/kuryer, makes pm2 start on boot, and creates an SSH key for
# GitHub Actions. At the end it prints the values for the GitHub secrets.
set -euo pipefail

DEPLOY_USER=deploy
APP_DIR=/var/www/kuryer
APP_PORT=3000
PUBLIC_IP=2.58.65.153
SSH_PORT=22
KEY_FILE=/root/github_deploy_kuryer

# 1. Node.js 20 (NodeSource) and pm2
if ! command -v node >/dev/null 2>&1 || ! node -v | grep -qE '^v(2[0-9])\.'; then
  apt-get update
  apt-get install -y ca-certificates curl gnupg
  curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
  apt-get install -y nodejs
fi
command -v pm2 >/dev/null 2>&1 || npm install -g pm2
apt-get install -y curl tar

# 2. Deploy user
id "$DEPLOY_USER" >/dev/null 2>&1 || adduser --disabled-password --gecos "" "$DEPLOY_USER"

# 3. App folder + pm2 config
mkdir -p "$APP_DIR/releases"
cat > "$APP_DIR/ecosystem.config.js" <<EOF
module.exports = {
  apps: [{
    name: "kuryer-frontend",
    cwd: "$APP_DIR/current",
    script: "server.js",
    instances: 1,
    exec_mode: "fork",
    max_memory_restart: "400M",
    env: {
      NODE_ENV: "production",
      PORT: "$APP_PORT",
      HOSTNAME: "127.0.0.1",
      NEXT_TELEMETRY_DISABLED: "1"
    }
  }]
};
EOF
chown -R "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR"

# 4. pm2 starts on boot under the deploy user
pm2 startup systemd -u "$DEPLOY_USER" --hp "/home/$DEPLOY_USER" >/dev/null
systemctl enable "pm2-$DEPLOY_USER" >/dev/null 2>&1 || true

# 5. SSH key that GitHub Actions uses to log in as deploy
if [ ! -f "$KEY_FILE" ]; then
  ssh-keygen -t ed25519 -N "" -C "github-actions-kuryer" -f "$KEY_FILE" >/dev/null
fi
install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh"
AUTH="/home/$DEPLOY_USER/.ssh/authorized_keys"
touch "$AUTH"
grep -qF "$(cat "$KEY_FILE.pub")" "$AUTH" || cat "$KEY_FILE.pub" >> "$AUTH"
chown "$DEPLOY_USER:$DEPLOY_USER" "$AUTH"
chmod 600 "$AUTH"

# 6. Values for GitHub secrets
HOSTKEY="$(cut -d' ' -f1,2 /etc/ssh/ssh_host_ed25519_key.pub)"
if [ "$SSH_PORT" = "22" ]; then KH="$PUBLIC_IP $HOSTKEY"; else KH="[$PUBLIC_IP]:$SSH_PORT $HOSTKEY"; fi

cat <<EOF

================ Add these as GitHub repository secrets ================
SSH_HOST          $PUBLIC_IP
SSH_PORT          $SSH_PORT
SSH_USER          $DEPLOY_USER
SSH_KNOWN_HOSTS   $KH
SSH_PRIVATE_KEY   (everything between the lines below, including BEGIN/END)
------------------------------------------------------------------------
$(cat "$KEY_FILE")
------------------------------------------------------------------------
After copying it into GitHub you can delete the private key here:
  rm $KEY_FILE
The app will listen on 127.0.0.1:$APP_PORT - point your domain to it
with the reverse proxy in deploy/nginx-kuryer.conf.
EOF
