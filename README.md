# Quidkey shopify integration

## Requirements

1. PHP 8.1
2. <a href="https://getcomposer.org/">Composer</a>
3. <a href="https://nodejs.org/en">Node.js</a>

There is also a ready-made environment for Laravel-based projects that you can deploy <https://laravel.com/docs/10.x/homestead>

## Laravel Installation

1. Download the project from git to the folder with your future site on the server
2. In the folder with the project, run the `composer install --no-dev` command
3. Copy the `.env.example` file to the `.env` file and fill in the application parameters:
    - Url (APP_URL)
    - parameters starting with DB_ (database connection)
    - at the very bottom are the SHOPIFY_API_KEY and SHOPIFY_API_SECRET parameters obtained from the dashboard of your Shopify application.
    - After them are the POSTMARK_SERVER_API_TOKEN and POSTMARK_SENDER_SIGNATURE parameters.
    - After them are the QUIDKEY_API_URL and QUIDKEY_TEST_MODE parameters (true/false).
4. Run the `php artisan migrate` command to generate the database structure
5. Execute the `php artisan key:generate` command.
6. Bookmark your domain in the Public folder of the project

More installation details can be found <a href="https://laravel.com/docs/10.x/installation">here</a>

If everything is successfully installed, open your website address and you will be redirected to /authenticate with an error - the server only accepts requests from Shopify with authorisation

## Configuring Shopify

After installing your server you need to reconfigure the application to the new URL, to do this:

1. Open the file extension/shopify.app.toml and change the application_url and redirect_urls parameters to your website address (in the redirect_urls field change only the domain, the paths remain the same)
2. Open the file extension/extensions/quidkey-checkout/shopify.extension.toml and change all parameters ending with _url, specify the address of your website in them.
3. After changing the parameters you need to publish the changes to Shopify, to do this:
    - Go to the extension folder and run `npm install` in the console
    - After installing the modules, run the command `npm run shopify app deploy` which will release your application (you can read more about Shopify CLI features here <https://shopify.dev/docs/api/shopify-cli>).
    - If everything went well Shopify CLI will show you a link to your release, it can also be found in the versions section of your application dashboard.
    - When changing configurations Shopify requires validation of your app, to submit your app for validation, open your latest release page and click ‘Submit for Review’ in the top right corner
    - Once your app has been approved, you will need to click ‘Release’ on your latest release page and your app will be released.

## Environment-specific development and deployment (Shopify App & Extension)

The repository contains multiple Shopify app configs to target different environments:

- `extension/shopify.app.dev.toml`
- `extension/shopify.app.onepix.toml`
- `extension/shopify.app.toml` (production)

The payments extension has environment-specific TOML files under `extension/extensions/quidkey-checkout/`:

- `shopify.extension.dev.toml`
- `shopify.extension.onepix.toml`
- `shopify.extension.prod.toml`

Scripts in `extension/package.json` switch the active extension TOML and run Shopify CLI with the corresponding app config.

From the `extension/` directory:

Development server

```bash
# Quidkey development
npm run dev:dev

# OnePix development
npm run dev:onepix

# Production app config (dev server)
npm run dev:prod
```

Deploy

```bash
# Quidkey development
npm run deploy:dev

# OnePix
npm run deploy:onepix

# Production
npm run deploy:prod
```

What these do under the hood:

```bash
npm run ext:switch:dev     # copies extensions/quidkey-checkout/shopify.extension.dev.toml -> shopify.extension.toml
npm run ext:switch:onepix  # copies extensions/quidkey-checkout/shopify.extension.onepix.toml -> shopify.extension.toml
npm run ext:switch:prod    # copies extensions/quidkey-checkout/shopify.extension.prod.toml -> shopify.extension.toml
```

Then they run Shopify CLI with the matching app config file.

Important: After switching environments and deploying, Quidkey administration must update webhook URLs in Quidkey’s backend to the proper environment endpoints. Otherwise, payment/refund webhooks may fail to reach the app, causing checkout flow issues (e.g., payment status not updating).
