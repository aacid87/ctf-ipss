#!/usr/bin/env python3
"""Genera sesiones.log de D-02 (ficha del catálogo v3).

Las cuatro líneas de la ficha se copian tal cual; el resto se genera con una
semilla fija para que el resultado sea siempre el mismo.
"""
import random
from pathlib import Path

random.seed(20261014)

FECHA = "2026-10-14"
VPN = "203.0.113.50"
CURICO = "203.0.113.61"
ATACANTE = "198.51.100.23"
TOTAL = 120

RUTAS_PERSONAL = ["/panel/inicio", "/panel/boletas", "/panel/clientes", "/panel/soporte"]
RUTAS_SOPORTE = ["/panel/soporte", "/panel/inicio"]
RUTAS_CLIENTE = ["/portal/inicio", "/portal/boletas", "/portal/reclamos"]
CLIENTES = {
    "cli-1033": "192.0.2.133",
    "cli-1047": "192.0.2.147",
    "cli-1062": "192.0.2.162",
    "cli-1078": "192.0.2.178",
    "cli-1085": "192.0.2.185",
}

usados_sid = {"8f2c1e9a", "3b7d90c2", "d90a14e8"}
usados_ga = {"884120", "551903", "662017"}


def nuevo_sid():
    while True:
        v = f"{random.getrandbits(32):08x}"
        if v not in usados_sid:
            usados_sid.add(v)
            return v


def nuevo_ga():
    while True:
        v = str(random.randint(100000, 999999))
        if v not in usados_ga:
            usados_ga.add(v)
            return v


def linea(hora, ip, cuenta, ruta, sid, ga):
    return f"{FECHA} {hora} | {ip} | {cuenta} | {ruta} | ANDES_SID={sid}... _ga=GA1.2.{ga}..."


def hora_aleatoria():
    s = random.randint(8 * 3600, 18 * 3600 + 3599)
    return f"{s // 3600:02d}:{(s % 3600) // 60:02d}:{s % 60:02d}"


# Sesiones: (cuenta, ip, sid, ga, rutas). Las tres primeras vienen de la ficha.
sesiones = [
    ("psoto", VPN, "8f2c1e9a", "884120", RUTAS_PERSONAL),
    ("jcontreras", VPN, "3b7d90c2", "551903", RUTAS_SOPORTE),
    ("jcontreras", CURICO, "d90a14e8", "662017", RUTAS_SOPORTE),
]
for cuenta in ["rvaldes", "cmunoz", "mrojas", "lcarcamo", "sfuentealba"]:
    sesiones.append((cuenta, VPN, nuevo_sid(), nuevo_ga(), RUTAS_PERSONAL))
for cuenta, ip in CLIENTES.items():
    sesiones.append((cuenta, ip, nuevo_sid(), nuevo_ga(), RUTAS_CLIENTE))

# Líneas de la ficha: la sesión de psoto, el robo y la cookie _ga compartida
filas = [
    linea("10:05:11", VPN, "psoto", "/panel/boletas", "8f2c1e9a", "884120"),
    linea("10:21:43", ATACANTE, "psoto", "/panel/boletas/exportar", "8f2c1e9a", "551903"),
    linea("11:02:09", VPN, "jcontreras", "/panel/soporte", "3b7d90c2", "551903"),
    linea("15:30:27", CURICO, "jcontreras", "/panel/soporte", "d90a14e8", "662017"),
]

# Tráfico normal hasta completar el total
while len(filas) < TOTAL:
    cuenta, ip, sid, ga, rutas = random.choice(sesiones)
    filas.append(linea(hora_aleatoria(), ip, cuenta, random.choice(rutas), sid, ga))

filas.sort()
destino = Path(__file__).resolve().parent.parent / "material" / "sesiones.log"
destino.write_text("\n".join(filas) + "\n", encoding="utf-8")
print(f"{len(filas)} líneas escritas")
