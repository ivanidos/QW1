# VK Dashboard

A comprehensive dashboard for VK social network with various utilities and a plugin system.

## Features

- **VK Integration**: Connect to your VK account and manage your social activities
- **Utilities**: Multiple built-in tools for friends, media, notifications, etc.
- **Plugin System**: Easy-to-use plugin architecture for extending functionality
- **Responsive Design**: Works on desktop and mobile devices
- **Tailwind CSS**: Modern, clean UI with Tailwind CSS framework

## Requirements

- PHP 7.4 or higher
- Web server (Apache/Nginx) or PHP's built-in server
- Internet connection for CDN resources (Tailwind CSS, Font Awesome)

## Installation

1. Clone or download this repository to your web server directory
2. Make sure your web server can execute PHP files
3. Access the dashboard through your browser

## Configuration

1. Edit `config.php` to set your VK application credentials:
   ```php
   define('VK_APP_ID', 'your_vk_app_id');
   define('VK_APP_SECRET', 'your_vk_app_secret');
   ```

2. Set up your VK application at https://dev.vk.com/

## Plugin System

The dashboard supports plugins that can extend functionality. To create a plugin:

1. Create a PHP file in the `plugins/` directory
2. Follow the plugin structure as shown in the examples
3. Each plugin should define a class with methods:
   - `getName()` - Returns the plugin name
   - `getDescription()` - Returns the plugin description
   - `render()` - Outputs the plugin UI

Example plugin structure:
```php
<?php
class MyPlugin {
    public static function getName() {
        return "My Plugin";
    }
    
    public static function getDescription() {
        return "Description of my plugin";
    }
    
    public static function render() {
        echo '<div>Plugin content here</div>';
    }
}
?>
```

## Built With

- PHP - Server-side scripting
- JavaScript - Client-side functionality
- Tailwind CSS - Styling framework
- Font Awesome - Icon library

## Usage

1. Navigate to the dashboard in your browser
2. Click "Login" to connect to VK (OAuth integration would be configured separately)
3. Use the various utilities in the main panel
4. Manage plugins from the Plugin Management section

## Security Notes

- This is a frontend demo; proper OAuth integration with VK API is required for production
- Store sensitive credentials securely and never commit them to version control
- Validate and sanitize all inputs when extending the dashboard

## License

This project is licensed under the MIT License - see the LICENSE file for details.