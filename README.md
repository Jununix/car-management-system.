# Car Management System (PHP + MySQL)

Features (full CRUD) for a car showroom with stock:

- **Add** a fuel or electric car model with all its specs (fuel: fuel type, transmission, seats, mileage;
  electric: battery capacity in kWh, warranty, range, recharge time). New models start with stock 0.
- **Buy** (on the shared Buy & Sell page): the showroom buys a quantity from a distributor. Stock goes up
  and the purchase is saved in the purchase history.
- **Sell**: the showroom sells a quantity to a customer. Stock goes down (never below 0) and the sale is
  saved in the sales history.
- **Edit** a model's details and specs. Stock changes only through Buy and Sell.
- **Delete** a model only if it has no purchase or sales records, so the history is always kept.

## Run with XAMPP

1. Install XAMPP (PHP 8.1 or newer) from https://www.apachefriends.org.
2. Copy this whole `car_management` folder into XAMPP's `htdocs` folder:
   - Windows: `C:\xampp\htdocs\car_management`
   - Linux: `/opt/lampp/htdocs/car_management`
   - macOS: `/Applications/XAMPP/htdocs/car_management`
3. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
4. Go to http://localhost/phpmyadmin, open the **Import** tab, choose
   `database/schema.sql` and click **Import**. This creates the `car_management` database.
5. Open http://localhost/car_management/.

`config.php` already uses XAMPP's default login (user `root`, empty password).
If you set a MySQL password, put it in `config.php`.

**Troubleshooting**
- *"Could not connect to MySQL"*: MySQL is not started, the schema was not imported,
  or the password in `config.php` is wrong.
- *MySQL won't start*: port 3306 is in use by another MySQL. Stop it, or change the port
  in XAMPP and in `config.php`.
- *Apache won't start*: port 80 is in use (often Skype or IIS). Change Apache's port to 8080
  and open http://localhost:8080/car_management/.

## Structure

```
index.php             redirects to public/
config.php            database settings
database/schema.sql   tables
src/                  classes (Car, FuelCar, ElectricCar, CarRepository, Database) + helpers
public/               web pages and CSS: index (dashboard), fuel, electric, edit_*, buy_sell
```
