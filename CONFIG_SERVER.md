# 服务器配置说明

## 数据库配置

在服务器上部署时，需要更新 `db.php` 文件中的数据库配置。

### 方法 1：直接修改 db.php（推荐）

编辑 `db.php` 文件，修改以下常量：

```php
define('DB_HOST', 'your_server_host');  // 例如: 'localhost' 或 '127.0.0.1'
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'your_database_name');
```

### 方法 2：使用环境变量

如果服务器支持环境变量，可以设置以下环境变量：
- `DB_HOST`
- `DB_USER`
- `DB_PASS`
- `DB_NAME`

## 常见问题排查

### 1. 空白页面问题

如果登录后出现空白页面，可能的原因：

1. **数据库连接失败**
   - 检查 `db.php` 中的数据库配置是否正确
   - 检查 MySQL 服务是否运行
   - 检查数据库用户权限

2. **PHP 错误未显示**
   - 临时启用错误显示：在 `db.php` 顶部设置 `ini_set('display_errors', 1);`
   - 检查服务器错误日志

3. **文件权限问题**
   - 确保 PHP 文件有读取权限
   - 确保 `uploads/` 目录有写入权限

### 2. 调试步骤

1. 访问 `test_connection.php` 检查数据库连接
2. 检查 PHP 错误日志
3. 临时启用错误显示进行调试

## 注意事项

- 生产环境建议关闭 `display_errors`（设置为 0）
- 确保数据库用户有足够的权限
- 检查 PHP 版本兼容性（建议 PHP 7.4+）
