# Link Catalog

A simple and elegant link catalog website with admin panel, built with PHP and SQLite.

## Features

- **Categorized links**: Organize links into categories like Education, Graphics, Text Editing, etc.
- **Dark/Light theme**: Toggle between dark and light themes with automatic preference saving
- **Admin panel**: Add, edit, and delete categories and links
- **Automatic favicons**: Automatically fetches and displays favicons for added links
- **Responsive design**: Works well on both desktop and mobile devices
- **SQLite database**: Lightweight and portable database solution

## Requirements

- PHP 7.0 or higher
- SQLite support enabled in PHP
- Web server (Apache, Nginx, etc.)

## Installation

1. Upload all files to your web server
2. Run the auto-installer by visiting `install.php` in your browser
3. Follow the instructions to complete the installation
4. For security, delete the `install.php` file after installation
5. Visit `index.php` to access your link catalog

## Usage

### Adding Categories and Links

1. Navigate to the admin panel using the "Admin Panel" button
2. Use the forms to add new categories and links
3. When adding a link, enter the title, URL, description, and select a category
4. The system will automatically fetch the favicon from the website

### Managing Content

- In the admin panel, you can view all categories and their associated links
- Use the delete buttons to remove unwanted links or categories
- Note: You must delete all links in a category before deleting the category itself

## File Structure

- `index.php`: Main catalog page
- `admin.php`: Administration panel
- `config.php`: Database configuration and initialization
- `functions.php`: Helper functions for database operations
- `install.php`: Auto-installation script
- `database.sqlite`: SQLite database file (created during installation)

## Security Notes

- Remove `install.php` after installation to prevent unauthorized reinstallation
- Make sure your web server has proper permissions to write to the database file
- Consider restricting access to the admin panel in production environments

## Customization

You can easily customize the default categories by modifying the array in `config.php`.
The design uses Tailwind CSS for styling, so you can modify the appearance by adjusting the classes in the HTML or adding custom CSS.