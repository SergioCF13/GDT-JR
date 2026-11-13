# Gestión financiera de servicios de maquinaria

Aplicación Laravel para administrar servicios de maquinaria agrícola, cobros, gastos y cuentas pendientes. El proyecto existente se conserva en Laravel 12 (PHP 8.2); AdminLTE 4 se integra mediante `jeroennoten/laravel-adminlte`.

## Estado de implementación

- **Fase 1:** panel AdminLTE, inicio de sesión, roles administrador/operador y creación protegida del primer administrador.
- **Fase 2:** CRUD de clientes y trabajadores con solo el atributo nombre; CRUD de maquinaria y proveedores con sus respectivos datos.
- **Fase 3:** registro de servicios y cobros parciales individuales o agrupados por cliente; impide cobrar más que el saldo y calcula importes decimales sin `float`. Hay comprobantes PDF para abonos, recibos agrupados, compras, pagos a proveedores, otros ingresos, egresos y pagos de sueldo, con opciones para ver o imprimir/descargar. El administrador puede eliminar servicios sin abonos; los servicios con historial de cobros se conservan.
- **Fase 4:** egresos y otros ingresos; cuentas por pagar de compras y nómina; anticipos y pagos parciales. Cada pago crea un único movimiento en `movimientos_financieros`.
- **Fase 5 (parcial):** dashboard con ingresos/egresos del mes, flujo neto, cuentas por cobrar/pagar y resumen mensual de servicios, compras, otros ingresos, egresos directos y nómina, con enlaces a pendientes por módulo.
- **Fase 6 (parcial):** PDF financiero y de servicios, con filtros por período, categoría, cliente y maquinaria; datos de empresa y logotipo configurables.
- **Fase 7 (parcial):** autorización, roles, reglas decimales, transacciones, anulación auditada con motivo y pruebas automatizadas.
- **Pendiente:** gráficos de evolución/distribución, filtros por fechas en tablas, DataTables, mantenimiento y resultado económico de maquinaria, historial consolidado por proveedor, comprobantes PDF individuales y reportes específicos de nómina/compras y financieros mensual/anual.
- No se crea información de prueba al sembrar la base de datos. Las pruebas generan datos aislados en SQLite en memoria.

## Preparación

1. Instala dependencias PHP con `composer install`.
2. Configura `.env` con una base MySQL existente y sus credenciales. En este entorno, la configuración apunta a `gdt`, que debe crearse en MySQL antes de migrar.
3. Ejecuta `php artisan migrate`.
4. Abre `/` y registra el primer administrador. El formulario solo se habilita mientras no exista ningún usuario; usa una contraseña de al menos 12 caracteres.
5. Inicia sesión en `/login`.
6. Ejecuta `php artisan storage:link` para publicar el logotipo configurado.
7. En Configuración, registra los datos de empresa y el saldo inicial **antes** de cargar movimientos; ese saldo queda bloqueado después del primer registro.

El middleware `administrator` protege catálogos y gestión de usuarios. Los operadores autenticados pueden registrar servicios, cobros, gastos, compras y pagos; solo administradores crean períodos de nómina. Los intentos de inicio de sesión y configuración inicial tienen limitación de frecuencia. No se pueden editar ni eliminar movimientos financieros confirmados.

## Modelo financiero propuesto

- `clientes` y `maquinarias` se relacionan uno-a-muchos con `servicios`. Un servicio crea una cuenta por cobrar; no modifica el flujo de efectivo. Un recibo de cobro puede agrupar asignaciones a varios servicios del mismo cliente, conservando un movimiento de caja por cada abono.
- Cada abono se registra en `cobros`, ligado al servicio. Cada cobro crea exactamente un movimiento de ingreso, mediante una clave única de origen.
- `trabajadores` se relacionan con períodos y pagos; `proveedores` con compras y pagos. Las compras/períodos son deudas; solo pagos confirmados generan movimientos de egreso.
- `egresos`, pagos de nómina y pagos de compras enlazan cada pago efectivo a un movimiento financiero único. El dashboard agrega el libro de movimientos y evita volver a sumar documentos fuente.
- `movimientos_financieros` es la fuente de caja y guarda dirección, importe decimal, fecha, categoría, medio de pago, usuario, referencia y motivo/autor/fecha de anulación.
- `users` registra autoría y rol. `configuraciones` guarda los datos de empresa. No existe todavía una bitácora general de cambios no financieros.

Los importes se almacenan como decimales. Los abonos y pagos se guardan dentro de transacciones y las restricciones únicas de origen evitan contabilizar dos veces un pago. El saldo disponible se calcula como saldo inicial configurado más ingresos confirmados menos egresos confirmados. Las anulaciones guardan autor, fecha y motivo, y el documento asociado vuelve a calcular su saldo pendiente.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
