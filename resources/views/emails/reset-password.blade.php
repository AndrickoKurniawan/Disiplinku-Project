<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Reset Kata Sandi — Disiplinku</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.6; padding: 20px; background-color: #f8fafc;">
    <div style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px;">
        <h2 style="margin-top: 0; color: #1d4ed8;">Reset Kata Sandi Disiplinku</h2>
        <p>Halo <strong>{{ $user->nama_lengkap }}</strong>,</p>
        <p>Kami menerima permintaan pengaturan ulang kata sandi untuk akun <strong>{{ $user->username }}</strong>. Klik tombol di bawah ini untuk membuat kata sandi baru:</p>

        <p style="margin: 26px 0;">
            <a href="{{ $resetUrl }}"
               style="display: inline-block; background-color: #1d4ed8; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 8px; font-weight: bold;">
                Atur Ulang Kata Sandi
            </a>
        </p>

        <p style="font-size: 13px; color: #64748b;">
            Tautan ini berlaku selama <strong>60 menit</strong>. Jika Anda tidak merasa meminta reset kata sandi, abaikan saja email ini.
        </p>
        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">
        <p style="font-size: 12px; color: #94a3b8; margin-bottom: 0;">
            Disiplinku — SMP Negeri 2 Sungai Apit
        </p>
    </div>
</body>
</html>