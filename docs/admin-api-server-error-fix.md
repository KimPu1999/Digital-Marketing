# Admin API server-error fix

## Incident

The admin client reported:

> The admin API encountered a server error. Check the Laravel logs.

The Laravel log identified the failing class load:

~~~text
Class "AppHttpControllersApi\Controller" not found
backend/app/Http/Controllers/Api/AdminGettingStartedController.php:10
~~~

## Root cause

AdminGettingStartedController had malformed PHP namespace and import declarations. The namespace separators were missing, so Laravel could not resolve the base controller while discovering or dispatching the admin getting-started route.

## Fix

Corrected the declarations to:

~~~php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
~~~

The admin API client now also:

- provides a dedicated rate-limit message for HTTP 429;
- provides a temporary-service message for HTTP 503;
- includes an X-Request-ID or X-Correlation-ID reference for 5xx responses when supplied by the API;
- avoids immediately retrying rate-limited GET requests.

## Verification

- PHP lint: passed for AdminGettingStartedController.php.
- Laravel route discovery: passed; GET|HEAD api/admin/getting-started is registered.
- Frontend ESLint: passed.
- Frontend TypeScript check: passed.
- Live HTTP verification: pending because no Laravel process was listening on 127.0.0.1:8000 during verification.
- Backend PHPUnit execution: unavailable in the current checkout because backend/vendor/phpunit/phpunit/phpunit is missing.

Start the local backend and verify the protected endpoint with:

~~~bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
curl -i -H 'Accept: application/json' http://127.0.0.1:8000/api/admin/getting-started
~~~

Unauthenticated access should return an authorization response rather than a PHP 500.
