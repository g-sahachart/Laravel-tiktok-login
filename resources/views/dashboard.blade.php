<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TikTok Login</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f0f0f;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .card {
            background: #1a1a1a;
            border-radius: 16px;
            padding: 40px;
            max-width: 420px;
            width: 100%;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        }
        .avatar {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #fe2c55;
            margin-bottom: 16px;
        }
        .avatar-placeholder {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background: #333;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin-bottom: 16px;
            border: 3px solid #fe2c55;
        }
        .display-name {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .bio {
            color: #a0a0a0;
            font-size: 14px;
            margin-bottom: 24px;
            line-height: 1.5;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat {
            background: #252525;
            border-radius: 12px;
            padding: 16px 12px;
        }
        .stat-value {
            font-size: 22px;
            font-weight: 700;
            color: #fe2c55;
        }
        .stat-label {
            font-size: 12px;
            color: #888;
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .profile-link {
            display: inline-block;
            background: #fe2c55;
            color: #fff;
            text-decoration: none;
            padding: 10px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s;
            margin-bottom: 16px;
        }
        .profile-link:hover {
            background: #e0284d;
        }
        .token-box {
            background: #252525;
            border-radius: 8px;
            padding: 12px 16px;
            margin-top: 16px;
            text-align: left;
        }
        .token-label {
            font-size: 11px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .token-value {
            font-size: 12px;
            color: #25f4ee;
            font-family: 'SF Mono', Monaco, monospace;
            word-break: break-all;
            line-height: 1.5;
        }
        .logout {
            display: inline-block;
            margin-top: 20px;
            color: #888;
            text-decoration: none;
            font-size: 14px;
        }
        .logout:hover {
            color: #fff;
        }
        .loading {
            color: #888;
            font-size: 16px;
            padding: 40px 0;
        }
        .error-msg {
            color: #ff6b6b;
            font-size: 14px;
            padding: 20px 0;
        }
        .json-box {
            background: #252525;
            border-radius: 8px;
            padding: 16px;
            margin-top: 16px;
            text-align: left;
            overflow-x: auto;
        }
        .json-box pre {
            font-size: 12px;
            color: #ccc;
            font-family: 'SF Mono', Monaco, Consolas, monospace;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-all;
            margin: 0;
        }
        .json-box .json-key { color: #25f4ee; }
        .json-box .json-string { color: #fe2c55; }
        .json-box .json-number { color: #b48ead; }
        .json-box .json-null { color: #888; }
        .json-label {
            font-size: 11px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div>
        <div class="card" id="card" style="display:none;">
            <div class="loading" id="loading">Loading profile...</div>
        </div>
        <div class="card" id="json-card" style="display:none; margin-top:16px; max-width:420px;">
            <div class="json-label">API Response JSON</div>
            <div class="json-box">
                <pre id="json-output"></pre>
            </div>
            <a href="/" class="logout" style="margin-top:16px;">Back to Login</a>
        </div>
    </div>

    <script>
        const params = new URLSearchParams(window.location.search);
        const token = params.get('token');

        if (!token) {
            const card = document.getElementById('card');
            card.style.display = 'block';
            document.getElementById('loading').innerHTML = 'No token found. <a href="/" class="profile-link" style="margin-top:16px;display:inline-block;">Back to Login</a>';
        } else {
            // Clean token from URL
            window.history.replaceState({}, '', '/dashboard');

            fetch('/api/user', {
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Accept': 'application/json',
                }
            })
            .then(r => {
                if (!r.ok) throw new Error('Unauthorized');
                return r.json();
            })
            .then(user => {
                // Show JSON
                document.getElementById('json-card').style.display = 'block';
                const jsonStr = JSON.stringify(user, null, 2);
                document.getElementById('json-output').innerHTML = jsonStr
                    .replace(/(".*?")(\s*:)/g, '<span class="json-key">$1</span>$2')
                    .replace(/:\s*(".*?")/g, ': <span class="json-string">$1</span>')
                    .replace(/:\s*(\d+)/g, ': <span class="json-number">$1</span>')
                    .replace(/:\s*(null)/g, ': <span class="json-null">$1</span>');

                const card = document.getElementById('card');
                const avatarSrc = user.avatar_large_url || user.avatar_url;
                const avatarHtml = avatarSrc
                    ? `<img src="${avatarSrc}" alt="Avatar" class="avatar">`
                    : `<div class="avatar-placeholder">🎵</div>`;

                const bio = user.bio_description
                    ? `<div class="bio">${user.bio_description}</div>`
                    : `<div class="bio" style="color:#555;">No bio</div>`;

                const profileLink = user.profile_deep_link
                    ? `<a href="${user.profile_deep_link}" target="_blank" class="profile-link">View TikTok Profile</a>`
                    : '';

                const fmt = n => Number(n || 0).toLocaleString();

                card.innerHTML = `
                    ${avatarHtml}
                    <div class="display-name">${user.display_name || 'TikTok User'}</div>
                    ${user.username ? `<div class="bio" style="color:#25f4ee;margin-bottom:8px;">@${user.username}</div>` : ''}
                    ${bio}
                    <div class="stats">
                        <div class="stat">
                            <div class="stat-value">${fmt(user.follower_count)}</div>
                            <div class="stat-label">Followers</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value">${fmt(user.following_count)}</div>
                            <div class="stat-label">Following</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value">${fmt(user.likes_count)}</div>
                            <div class="stat-label">Likes</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value">${fmt(user.video_count)}</div>
                            <div class="stat-label">Videos</div>
                        </div>
                    </div>
                    ${profileLink}
                    <div class="token-box">
                        <div class="token-label">API Token (Sanctum)</div>
                        <div class="token-value">${token}</div>
                    </div>
                    <a href="/" class="logout">Logout</a>
                `;
            })
            .catch(() => {
                document.getElementById('card').innerHTML = `
                    <div class="error-msg">Failed to load profile. Token may be invalid.</div>
                    <a href="/" class="profile-link">Back to Login</a>
                `;
            });
        }
    </script>
</body>
</html>
