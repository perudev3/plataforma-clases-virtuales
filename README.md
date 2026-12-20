<p align="center"><img src="https://res.cloudinary.com/dtfbvvkyp/image/upload/v1566331377/laravel-logolockup-cmyk-red.svg" width="400"></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/d/total.svg" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/v/stable.svg" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/license.svg" alt="License"></a>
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

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 1500 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[British Software Development](https://www.britishsoftware.co)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- [UserInsights](https://userinsights.com)
- [Fragrantica](https://www.fragrantica.com)
- [SOFTonSOFA](https://softonsofa.com/)
- [User10](https://user10.com)
- [Soumettre.fr](https://soumettre.fr/)
- [CodeBrisk](https://codebrisk.com)
- [1Forge](https://1forge.com)
- [TECPRESSO](https://tecpresso.co.jp/)
- [Runtime Converter](http://runtimeconverter.com/)
- [WebL'Agence](https://weblagence.com/)
- [Invoice Ninja](https://www.invoiceninja.com)
- [iMi digital](https://www.imi-digital.de/)
- [Earthlink](https://www.earthlink.ro/)
- [Steadfast Collective](https://steadfastcollective.com/)
- [We Are The Robots Inc.](https://watr.mx/)
- [Understand.io](https://www.understand.io/)
- [Abdel Elrafa](https://abdelelrafa.com)
- [Hyper Host](https://hyper.host)
- [Appoly](https://www.appoly.co.uk)
- [OP.GG](https://op.gg)

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Configuración de ESIPEC Campus Virtual

### Requisitos y puesta en marcha

1. Configura en el archivo .env la conexión de base de datos, APP_URL, APP_KEY y el servidor de correo.
2. Instala dependencias con composer install --no-dev --optimize-autoloader.
3. Ejecuta las migraciones y el administrador inicial:

~~~bash
php artisan migrate --force
php artisan db:seed --class=AdminUserSeeder --force
php artisan storage:link
php artisan optimize:clear
~~~

4. Configura el correo antes de iniciar sesión. El campus utiliza enlaces de acceso firmados, de un solo uso y con vencimiento de 10 minutos. No se utiliza el correo como contraseña.
5. El administrador inicial se crea con el correo definido en ADMIN_EMAIL (por defecto admin@esipec.pe). El acceso se completa desde el enlace que llega a ese buzón.

### Pagos Izipay

Configura estas variables privadas en el .env del servidor:

- IZIPAY_USERNAME
- IZIPAY_PASSWORD_TEST
- IZIPAY_PASSWORD_PROD
- KEY_PUBLIC_TEST
- KEY_PUBLIC_PROD
- IZIPAY_API (por defecto usa el endpoint de creación de pagos de Izipay)

Configura en Izipay la notificación hacia:

https://TU-DOMINIO/izipay/webhook

La inscripción de prueba de un curso pagado no marca el curso como pagado: solo permite acceder a las lecciones que el docente haya marcado como vista previa. El acceso completo se habilita después de validar la notificación firmada de Izipay y el importe de la orden guardada en la base de datos.

### Verificaciones

Las pruebas de acceso, inscripción y progreso están en tests/Feature/PlatformAccessTest.php. Se ejecutan con:

~~~bash
vendor/bin/phpunit
~~~


### Certificados digitales

Cuando un estudiante completa todas las lecciones de un curso que incluye certificación y tiene su pago confirmado (o está inscrito en un curso gratuito), el sistema emite un certificado único. El estudiante puede consultarlo en Mis certificados, imprimirlo o guardarlo como PDF desde el navegador. Si el curso tiene QR habilitado, el certificado muestra un código QR que dirige a la verificación pública. La página principal incluye un formulario para consultar el código de cualquier certificado.
