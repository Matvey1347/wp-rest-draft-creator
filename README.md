# WordPress Draft Post API Test

Small PHP script that creates a draft post on a WordPress site via the REST API.

## Requirements

- PHP with cURL extension enabled
- WordPress user with permission to create posts
- WordPress Application Password recommended

## Usage

```bash
php create-wp-draft.php https://example.com username application_password
```

## Expected result

On success:

```bash
Created draft post ID: 123
```

On error, the script prints a short readable message with:

- HTTP status code
- WordPress error code/message when available
- explanation of the likely problem

## Notes

The script sends a `POST` request to:

```text
/wp-json/wp/v2/posts
```

Payload:

```json
{
  "title": "Test draft post from API",
  "content": "This is a test draft post created via the WordPress REST API.",
  "status": "draft"
}
```
