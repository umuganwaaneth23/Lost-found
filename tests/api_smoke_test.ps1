$baseUrl = 'http://127.0.0.1:8080/backend/api.php'

$health = Invoke-RestMethod -Method Get -Uri "$baseUrl/health"
if (-not $health.success) { throw 'Health check failed' }

$admin = Invoke-RestMethod -Method Post -Uri "$baseUrl/auth/login" -ContentType 'application/json' -Body '{"email":"admin@claimback.local","password":"AdminPass123"}'
$headers = @{ Authorization = "Bearer $($admin.data.token)" }
$dashboard = Invoke-RestMethod -Method Get -Uri "$baseUrl/admin/dashboard" -Headers $headers
if (-not $dashboard.success) { throw 'Administrator dashboard failed' }

Write-Output "Health: operational"
Write-Output "Admin login: successful"
Write-Output "Admin dashboard: successful"
