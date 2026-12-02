# FitTrack setup (XAMPP)
1. Copy `backend/` to `C:\xampp\htdocs\fittrack\backend`. Start Apache + MySQL.
2. phpMyAdmin > Import `backend/database/schema.sql` (creates DB `fittrack` + 19 seed exercises).
3. Edit `backend/config/config.php`: set a long random `FT_SECRET`, DB user/pass.
4. Make sure Apache `mod_rewrite` is on and `AllowOverride All` for htdocs (needed for `.htaccess`).
5. Frontend: `cd frontend && cp .env.example .env && npm install && npm run dev`
6. Open http://localhost:5173, register, start a workout.
Install on Android: deploy over HTTPS (PWA requirement), open in Chrome, tap Install app. For local phone testing use your PC LAN IP in VITE_API_URL and Chrome flag "Insecure origins treated as secure".
