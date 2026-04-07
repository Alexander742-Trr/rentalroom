# TURN Setup (Self Hosted)

This project now reads TURN/STUN config from `.env` and uses it in `call.php`.

## 1) Update .env

Use your real domain and credentials:

```
RTC_STUN_URLS=stun:turn.yourdomain.com:3478
RTC_TURN_URLS=turn:turn.yourdomain.com:3478?transport=udp,turn:turn.yourdomain.com:3478?transport=tcp,turns:turn.yourdomain.com:5349?transport=tcp
RTC_TURN_USERNAME=roomifyturn
RTC_TURN_PASSWORD=very_strong_password
```

## 2) Coturn install (Ubuntu)

```
sudo apt update
sudo apt install -y coturn
```

Copy `ops/coturn/turnserver.conf.example` to `/etc/turnserver.conf` and edit:
- `realm`
- `external-ip`
- `user`

Enable service:

```
sudo systemctl enable coturn
sudo systemctl restart coturn
sudo systemctl status coturn
```

## 3) Firewall

Open these ports on server + cloud firewall:
- `3478` UDP/TCP
- `5349` TCP (TLS)
- `49152-65535` UDP relay range

## 4) TLS certificate (for turns)

Set in turnserver config:
- `cert=/path/fullchain.pem`
- `pkey=/path/privkey.pem`

## 5) Verify

1. Open two browsers on different networks.
2. Login as buyer/owner and open call.
3. If connected across networks, TURN is working.

## Notes

- Without TURN/STUN, WebRTC may fail outside local network/NAT.
- Keep TURN password strong and rotate periodically.
- Prefer `turns:` in production.
