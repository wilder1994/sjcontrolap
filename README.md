# SJControlAP

Sistema web de control operativo para SJ Seguridad Privada LTDA.

## Modulos actuales
- Armamento, fotos, documentos y renovaciones.
- Clientes, puestos y trabajadores.
- Asignaciones, transferencias y cartera operativa.
- Reportes, alertas, auditoria y mapa.
- Patrullaje con turnos, visitas, tracking, revista de guardas y revista de armamento.
- Usuarios por modulos y vinculo con trabajador.

## Reglas base del modelo
- `Cliente` tiene muchos `Puestos`.
- `Trabajador` pertenece a un `Cliente`.
- Los usuarios operativos deben vincularse a un `Trabajador`.
- Guardas y OMT se asignan operativamente a puestos mediante `worker_post_assignments`.
- Patrullaje consume puestos, guardas asignados, armas del puesto y moto del supervisor.

## Patrullaje
Incluye:
- inicio y cierre de turno,
- checklist obligatorio del supervisor,
- checklist diario de motocicleta,
- datos maestros del vehiculo,
- tracking de ubicacion,
- visitas a puestos,
- revista obligatoria de guardas con foto y firmas,
- actividades del plan de trabajo,
- revista y aseo de armamento con evidencias fotograficas.

## Stack
- Laravel 10
- PHP 8.1
- MySQL
- Vite 5
- Tailwind CSS
- Alpine.js
- Leaflet

## Entorno local
- URL: `http://sjcontrolap.test`
- Base principal: `sjcontrolap`
- Base de pruebas: `sjcontrolap_testing`

## Puesta en marcha
```bash
composer install
npm install
php artisan migrate:fresh --seed
npm run build
```

## Datos de prueba sembrados
- 5 clientes
- 5 puestos
- 5 guardas
- 2 supervisores con usuario
- usuarios demo de administracion y supervisores

## Calidad
Antes de cerrar cambios en desarrollo se usa como minimo:
```bash
php artisan optimize:clear
php artisan test --filter=PatrolShiftTest
npm run build
```

## Repositorio
Remoto principal:
- `https://github.com/wilder1994/sjcontrolap.git`