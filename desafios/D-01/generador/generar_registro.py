#!/usr/bin/env python3
"""Genera consultas_portal.log de D-01 (ficha del catálogo v3).

Las líneas especiales se copian de la ficha; el resto se genera con una
semilla fija para que el resultado sea siempre el mismo.
"""
import random
from pathlib import Path

random.seed(20261013)

FECHA = "2026-10-13"
CONSULTA = "SELECT id, rol FROM usuarios WHERE usuario = '{u}' AND clave = '...'"
VPN = "203.0.113.50"
PERSONAL = ["rvaldes", "cmunoz", "mrojas", "jcontreras", "psoto", "lcarcamo", "sfuentealba"]
CLIENTES = {
    "cli-1033": "192.0.2.133",
    "cli-1047": "192.0.2.147",
    "cli-1062": "192.0.2.162",
    "cli-1078": "192.0.2.178",
    "cli-1085": "192.0.2.185",
}
TOTAL = 145
FALLOS = 8


def linea(hora, ip, consulta, resultado):
    return f"{FECHA} {hora} | {ip} | {consulta} | {resultado}"


def hora_aleatoria():
    s = random.randint(8 * 3600, 20 * 3600 + 3599)
    return f"{s // 3600:02d}:{(s % 3600) // 60:02d}:{s % 60:02d}"


def actor_aleatorio():
    if random.random() < 0.6:
        return random.choice(PERSONAL), VPN, "staff"
    u = random.choice(list(CLIENTES))
    return u, CLIENTES[u], "cliente"


# Líneas copiadas de la ficha (inicio legítimo de admin, dos normales y las 4 del atacante)
ATAQUE = "198.51.100.23"
especiales = [
    ("08:55:41", VPN, CONSULTA.format(u="admin"), "filas=1 rol=admin"),
    ("09:12:04", VPN, CONSULTA.format(u="psoto"), "filas=1 rol=staff"),
    ("11:47:30", VPN, CONSULTA.format(u="lcarcamo"), "filas=0"),
    ("22:38:02", ATAQUE, CONSULTA.format(u='admin"--'), "filas=0"),
    ("22:39:15", ATAQUE, CONSULTA.format(u="admin'--"), "ERROR 1064"),
    ("22:41:17", ATAQUE, CONSULTA.format(u="admin'-- "), "filas=1 rol=admin"),
    ("22:42:05", ATAQUE, "SELECT usuario, clave FROM usuarios", "filas=308"),
]
filas = [linea(*e) for e in especiales]

# Error legítimo de un usuario con apóstrofe en el nombre
filas.append(linea("15:08:33", "192.0.2.121", CONSULTA.format(u="d'avila"), "ERROR 1064"))

# Fallos de contraseña
for _ in range(FALLOS):
    u, ip, _rol = actor_aleatorio()
    filas.append(linea(hora_aleatoria(), ip, CONSULTA.format(u=u), "filas=0"))

# Tráfico normal hasta completar el total
while len(filas) < TOTAL:
    u, ip, rol = actor_aleatorio()
    filas.append(linea(hora_aleatoria(), ip, CONSULTA.format(u=u), f"filas=1 rol={rol}"))

filas.sort()
destino = Path(__file__).resolve().parent.parent / "material" / "consultas_portal.log"
destino.write_text("\n".join(filas) + "\n", encoding="utf-8")
print(f"{len(filas)} líneas escritas")
