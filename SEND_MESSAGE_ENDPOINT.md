# Send Message Endpoint Documentation

## Endpoint Details

**URL:** `POST /api/chats/{chat}/messages`

**Description:** Adds a message to a chat. If the message is from a user, it automatically calls the AI model and returns the assistant's response.

## Request Parameters

### URL Parameters

-   `chat` (required): The chat ID

### Request Body (JSON or Form Data)

| Field            | Type    | Required | Description                                         |
| ---------------- | ------- | -------- | --------------------------------------------------- |
| `role`           | string  | Yes      | Message role: `user`, `assistant`, or `system`      |
| `content`        | string  | Optional | Text content of the message                         |
| `image`          | file    | Optional | Image file (for multipart/form-data)                |
| `image.base64`   | string  | Optional | Base64 encoded image                                |
| `image.filename` | string  | Optional | Filename for base64 image                           |
| `title`          | string  | Optional | Chat title (used for first message)                 |
| `model_number`   | integer | Optional | AI model to use: `1`, `2`, or `3` (defaults to `1`) |

**Note:** Either `content` or `image` must be provided.

## Special Behavior for Model 3

When `model_number` is set to `3` and an image is provided:

-   The image file is sent to the AI model as a multipart/form-data attachment
-   The image can be sent as:
    -   A file upload (`image` field in multipart/form-data)
    -   Base64 encoded (`image.base64` field)

## Request Examples

### Example 1: Text Message with Model 1 (Default)

```bash
POST /api/chats/1/messages
Content-Type: application/json

{
  "role": "user",
  "content": "What is artificial intelligence?",
  "model_number": 1
}
```

### Example 2: Text Message with Model 2

```bash
POST /api/chats/1/messages
Content-Type: application/json

{
  "role": "user",
  "content": "Explain quantum computing",
  "model_number": 2
}
```

### Example 3: Image Message with Model 3 (File Upload)

```bash
POST /api/chats/1/messages
Content-Type: multipart/form-data

{
  "role": "user",
  "content": "Analyze this image",
  "model_number": 3,
  "image": [FILE]
}
```

### Example 4: Image Message with Model 3 (Base64)

```bash
POST /api/chats/1/messages
Content-Type: application/json

{
  "role": "user",
  "content": "What's in this image?",
  "model_number": 3,
  "image": {
    "base64": "data:image/png;base64,iVBORw0KGgoAAAANS...",
    "filename": "image.png"
  }
}
```

### Example 5: Image-Only Message with Model 3

```bash
POST /api/chats/1/messages
Content-Type: multipart/form-data

{
  "role": "user",
  "model_number": 3,
  "image": [FILE]
}
```

## Response Format

### Success Response (201 Created)

```json
{
    "message": "Message added",
    "data": {
        "id": 1,
        "role": "user",
        "content": "What is AI?",
        "image_url": null,
        "date": "2025-01-15T10:30:00.000000Z"
    },
    "assistant_message": {
        "id": 2,
        "role": "assistant",
        "content": "AI response from the model...",
        "image_url": null,
        "date": "2025-01-15T10:30:01.000000Z"
    },
    "model_used": 1
}
```

### Error Response (422 Validation Error)

```json
{
    "message": "Either content or image is required."
}
```

### AI Error Response (Still 201, but with error field)

```json
{
    "message": "Message added",
    "data": {
        "id": 1,
        "role": "user",
        "content": "Test message",
        "image_url": null,
        "date": "2025-01-15T10:30:00.000000Z"
    },
    "ai_error": "Failed to get AI response: Model 1 URL is not configured..."
}
```

## cURL Examples

### Text Message

```bash
curl -X POST http://localhost:8000/api/chats/1/messages \
  -H "Content-Type: application/json" \
  -d '{
    "role": "user",
    "content": "Hello, how are you?",
    "model_number": 1
  }'
```

### Image File with Model 3

```bash
curl -X POST http://localhost:8000/api/chats/1/messages \
  -F "role=user" \
  -F "content=Analyze this image" \
  -F "model_number=3" \
  -F "image=@/path/to/image.jpg"
```

### Base64 Image with Model 3

```bash
curl -X POST http://localhost:8000/api/chats/1/messages \
  -H "Content-Type: application/json" \
  -d '{
    "role": "user",
    "content": "What is in this image?",
    "model_number": 3,
    "image": {
      "base64": "data:image/jpeg;base64,/9j/4AAQSkZJRg...",
      "filename": "photo.jpg"
    }
  }'
```

## Notes

1. **Automatic AI Response**: When a user message is added, the system automatically calls the specified AI model (or Model 1 by default) and creates an assistant message with the response.

2. **Image Handling for Model 3**:

    - Model 3 receives images as multipart/form-data file attachments
    - Images are stored locally first, then the file path is sent to the model
    - Supported formats: JPEG, PNG, GIF, WebP

3. **Error Handling**: If the AI model call fails, the user message is still saved, and an error message is included in the response.

4. **Model Selection**:
    - Model 1: Default, text-only
    - Model 2: Text-only
    - Model 3: Supports both text and images
