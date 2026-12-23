# Cómo trabajamos en este repositorio

## Reglas
- `main` siempre debe funcionar. Nadie hace commits directo en `main`.
- Una rama por tarea, de corta duración.
- Todo cambio entra a `main` mediante un Pull Request aprobado por un integrante distinto del autor.
- Antes de crear una rama: `git pull` en `main`.

## Convención de nombres de ramas
- `feat/` → nueva funcionalidad
- `fix/` → corrección de error
- `docs/` → documentación
- `test/` → pruebas
- `desafio/` → material de un desafío

## Flujo de trabajo
1. `git switch main`
2. `git pull`
3. `git switch -c nombre-de-la-rama`
4. Hacer los cambios
5. `git add archivo1 archivo2` (cada archivo por su nombre; nunca `git add .`)
6. `git commit -m "mensaje claro"`
7. `git push -u origin nombre-de-la-rama`
8. Abrir Pull Request en GitHub y asignar revisor.
