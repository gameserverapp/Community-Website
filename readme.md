The GameServerApp.com community website has all the basics setup for you, so you can focus on the details and custom design.

You can use the GSA pagebuilder, or setup your custom HTML webpages. The Community website is built on top of the [Laravel framework](https://laravel.com/docs/13.x).

You can find all assets (js & css) files in `/resources/assets/`. The JS & CSS files in the public dir should NOT be used to customize. 

After making changes to the assets, please run `npm run production`. Or have Laravel Mix compile the assets for you after each change automatically: `npm run watch`.

Use `nvm use 20.19.0 && npm run watch` when using NVM.

# Set up the community website

In the wiki you can find a walk-through guide on how to [install the community website on your own VPS server](https://github.com/gameserverapp/Community-Website/wiki/Self%E2%80%90hosted-Cloud-VPS-Community-website). You can skip the steps below if you choose this option.

## Install

Rename `.env.example` to `.env`. Change the parameters in the `.env` to your GSA OAuth API keys as shown on your [API settings page](https://dash.gameserverapp.com/configure/api). 

### Command line installation
Now we need to run a couple commands. Navigate into the project root.
We recommend using PHP 8.3+ and Node.js v20.19.0 (or `nvm install 20.19.0 && nvm use 20.19.0` when using NVM).

```@cli
$ composer install
```

This project uses Laravel Mix to build the assets. You can run it once with `npm run production` or for development purposes with `npm run watch`.

If you are deploying your code to your webserver, we suggest you run the following commands in the web root:

```@cli
composer install --no-interaction --no-dev --prefer-dist
php artisan down
npm install --loglevel=error
npm run production
chown -R www-data:www-data ./*
php artisan up
```

# Issues
If you experience any (security) issues, please contact `support@gameserverapp.com`.

## License

The Community website is open-sourced software licensed under the [MIT license](http://opensource.org/licenses/MIT).