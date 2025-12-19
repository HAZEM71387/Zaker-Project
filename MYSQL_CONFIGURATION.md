# MySQL Configuration for Port 3307

## Required .env Settings

Make sure your `.env` file has these MySQL settings:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

## Example Configuration

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=myproject
DB_USERNAME=root
DB_PASSWORD=
```

## Troubleshooting

If you're still getting connection errors:

1. **Verify MySQL is running on port 3307:**

    - Check if MySQL service is running
    - Verify the port in your MySQL configuration (my.ini or my.cnf)

2. **Test the connection:**

    ```bash
    php artisan tinker
    DB::connection()->getPdo();
    ```

3. **Clear config cache after changing .env:**

    ```bash
    php artisan config:clear
    ```

4. **Create the database if it doesn't exist:**

    - Log into MySQL: `mysql -u root -p -P 3307`
    - Create database: `CREATE DATABASE your_database_name;`

5. **Run migrations:**
    ```bash
    php artisan migrate
    ```
