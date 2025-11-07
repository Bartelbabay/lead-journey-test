## Start
1. Clone the repo
2. `cd cloned_repo`
3. Rename or copy `.env.example` to `.env` and make your configuration changes (DB connection) inside
4. Run `composer install`
5. Run `npm install && npm run build`
6. Then open 2 more terminal tabs and run these commands:
   * `php artisan migrate && php artisan db:seed` - Creates DB structure and fill it with the dummy data
   * `php artisan serve` - Starts your local server
   * `php artisan schedule:work` - Starts scheduler in debug mode (To make scheduled task daily-sales works in debug mode)
   * `php artisan queue:work` - Starts queue daemon to send notifications about some product going out of stock

Then you could navigate to http://127.0.0.1:8000 into your browser

Standard credentials:
* email: `admin@example.com`
* password `password`

For tests all notifications saving to log file, you could find it into `./storage/logs/laravel.log`
