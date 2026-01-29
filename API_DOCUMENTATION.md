# TikTok Login API Documentation

Base URL: `http://localhost:8000/api`

---

## Endpoints

### 1. Get TikTok Authorization URL

Generate a TikTok OAuth 2.0 authorization URL for user login.

**Request**

```
GET /api/tiktok/auth-url
```

**Headers**

| Header | Value |
|--------|-------|
| Accept | application/json |

**Response** `200 OK`

```json
{
  "auth_url": "https://www.tiktok.com/v2/auth/authorize/?client_key=...&scope=user.info.basic%2Cuser.info.profile%2Cuser.info.stats&response_type=code&redirect_uri=http%3A%2F%2Flocalhost%3A3000%2Fauth%2Ftiktok%2Fcallback&state=abc123...",
  "state": "abc123..."
}
```

| Field | Type | Description |
|-------|------|-------------|
| auth_url | string | Full TikTok authorization URL to redirect the user to |
| state | string | Random state parameter for CSRF protection |

**Flow**

1. Client calls this endpoint to get the `auth_url`
2. Redirect user to `auth_url` in the browser
3. User authorizes the app on TikTok
4. TikTok redirects back to `TIKTOK_REDIRECT_URI` with `code` and `state` query parameters

---

### 2. TikTok Callback (Exchange Code for Token)

Exchange the authorization code from TikTok for a Sanctum API token and user data.

**Request**

```
POST /api/tiktok/callback
```

**Headers**

| Header | Value |
|--------|-------|
| Content-Type | application/json |
| Accept | application/json |

**Body**

```json
{
  "code": "authorization_code_from_tiktok"
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| code | string | Yes | Authorization code received from TikTok redirect |

**Response** `200 OK`

```json
{
  "token": "1|abc123def456...",
  "user": {
    "id": 1,
    "open_id": "afd97af1-2345-6789-abcd-ef0123456789",
    "display_name": "example_user",
    "avatar_url": "https://p16-sign-sg.tiktokcdn.com/...",
    "avatar_large_url": "https://p16-sign-sg.tiktokcdn.com/...",
    "follower_count": 1500,
    "following_count": 200,
    "likes_count": 50000,
    "video_count": 45,
    "bio_description": "Hello world!",
    "profile_deep_link": "https://www.tiktok.com/@example_user",
    "tiktok_token_expires_at": "2026-01-30T05:37:34.000000Z",
    "created_at": "2026-01-29T05:37:34.000000Z",
    "updated_at": "2026-01-29T05:37:34.000000Z"
  }
}
```

| Field | Type | Description |
|-------|------|-------------|
| token | string | Sanctum Bearer token for authenticated requests |
| user | object | User profile data from TikTok |

**Error Responses**

`422 Unprocessable Entity` - Validation error

```json
{
  "message": "The code field is required.",
  "errors": {
    "code": ["The code field is required."]
  }
}
```

`500 Internal Server Error` - TikTok API error

```json
{
  "message": "TikTok token exchange failed: ..."
}
```

---

### 3. Get Authenticated User

Retrieve the currently authenticated user's profile.

**Request**

```
GET /api/user
```

**Headers**

| Header | Value |
|--------|-------|
| Accept | application/json |
| Authorization | Bearer {token} |

**Response** `200 OK`

```json
{
  "id": 1,
  "open_id": "afd97af1-2345-6789-abcd-ef0123456789",
  "display_name": "example_user",
  "avatar_url": "https://p16-sign-sg.tiktokcdn.com/...",
  "avatar_large_url": "https://p16-sign-sg.tiktokcdn.com/...",
  "follower_count": 1500,
  "following_count": 200,
  "likes_count": 50000,
  "video_count": 45,
  "bio_description": "Hello world!",
  "profile_deep_link": "https://www.tiktok.com/@example_user",
  "tiktok_token_expires_at": "2026-01-30T05:37:34.000000Z",
  "created_at": "2026-01-29T05:37:34.000000Z",
  "updated_at": "2026-01-29T05:37:34.000000Z"
}
```

**Error Response**

`401 Unauthorized`

```json
{
  "message": "Unauthenticated."
}
```

---

## User Object

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Internal user ID |
| open_id | string | TikTok unique user identifier |
| display_name | string \| null | TikTok display name |
| avatar_url | string \| null | Profile avatar thumbnail URL |
| avatar_large_url | string \| null | Profile avatar large URL |
| follower_count | integer | Number of followers |
| following_count | integer | Number of accounts following |
| likes_count | integer | Total likes received |
| video_count | integer | Total videos posted |
| bio_description | string \| null | Profile bio text |
| profile_deep_link | string \| null | TikTok profile URL |
| tiktok_token_expires_at | string \| null | TikTok access token expiry (ISO 8601) |
| created_at | string | Account creation timestamp (ISO 8601) |
| updated_at | string | Last update timestamp (ISO 8601) |

> Note: `tiktok_access_token` and `tiktok_refresh_token` are stored but hidden from API responses.

---

## Authentication

All protected endpoints require a Sanctum Bearer token in the `Authorization` header:

```
Authorization: Bearer 1|abc123def456...
```

The token is obtained from the `POST /api/tiktok/callback` endpoint after a successful TikTok login.

---

## Login Flow

```
Client                          Server                         TikTok
  |                               |                              |
  |  GET /api/tiktok/auth-url     |                              |
  |------------------------------>|                              |
  |  { auth_url, state }          |                              |
  |<------------------------------|                              |
  |                               |                              |
  |  Redirect user to auth_url    |                              |
  |------------------------------------------------------------->|
  |                               |                              |
  |  User authorizes              |                              |
  |<-------------------------------------------------------------|
  |  Redirect to redirect_uri     |                              |
  |  with ?code=...&state=...     |                              |
  |                               |                              |
  |  POST /api/tiktok/callback    |                              |
  |  { code: "..." }              |                              |
  |------------------------------>|                              |
  |                               |  Exchange code for token     |
  |                               |----------------------------->|
  |                               |  { access_token, open_id }   |
  |                               |<-----------------------------|
  |                               |                              |
  |                               |  GET /v2/user/info           |
  |                               |----------------------------->|
  |                               |  { user data }               |
  |                               |<-----------------------------|
  |                               |                              |
  |  { token, user }              |                              |
  |<------------------------------|                              |
  |                               |                              |
  |  GET /api/user                |                              |
  |  Authorization: Bearer token  |                              |
  |------------------------------>|                              |
  |  { user }                     |                              |
  |<------------------------------|                              |
```

---

## TikTok API Raw Responses

### GET /v2/user/info

Raw response returned by TikTok when fetching user profile data.

```json
{
  "data": {
    "user": {
      "video_count": 0,
      "avatar_large_url": "https://p16-sign-va.tiktokcdn.com/musically-maliva-obj/...~tplv-tiktokx-cropcenter:1080:1080.jpeg?...",
      "avatar_url": "https://p16-sign-va.tiktokcdn.com/musically-maliva-obj/...~tplv-tiktokx-cropcenter:168:168.jpeg?...",
      "bio_description": "",
      "display_name": "shc",
      "follower_count": 11,
      "username": "g_shc",
      "following_count": 10,
      "likes_count": 0,
      "open_id": "-000rQzCcqWn2WjKR-Fc_9O2AWHp84ZY0pst",
      "profile_deep_link": "https://vm.tiktok.com/ZMDSV6VKJ/"
    }
  },
  "error": {
    "code": "ok",
    "message": "",
    "log_id": "20260129144345527C4E381AAC98008ECD"
  }
}
```

| Field | Type | Description |
|-------|------|-------------|
| data.user.open_id | string | TikTok unique user identifier |
| data.user.display_name | string | User's display name |
| data.user.username | string | User's TikTok username |
| data.user.avatar_url | string | Profile avatar thumbnail (168x168) |
| data.user.avatar_large_url | string | Profile avatar large (1080x1080) |
| data.user.bio_description | string | Profile bio text |
| data.user.follower_count | integer | Number of followers |
| data.user.following_count | integer | Number of accounts following |
| data.user.likes_count | integer | Total likes received |
| data.user.video_count | integer | Total videos posted |
| data.user.profile_deep_link | string | TikTok profile deep link URL |
| error.code | string | Error code (`"ok"` on success) |
| error.message | string | Error message (empty on success) |
| error.log_id | string | TikTok request log ID for debugging |
