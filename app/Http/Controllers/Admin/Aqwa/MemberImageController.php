<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaUser;
use App\Support\SharedImage;
use Illuminate\Http\Response;

/**
 * Menyajikan gambar milik member (tanda tangan & foto) yang file fisiknya
 * mungkin berada di project aqwa.
 *
 * Dipakai supaya halaman admin bisa menampilkan gambar tanpa bergantung
 * pada URL publik yang mungkin belum dapat diakses dari server ini.
 */
class MemberImageController extends Controller
{
    /**
     * Tanda tangan member.
     */
    public function signature(int $id): Response
    {
        $user = AqwaUser::findOrFail($id);

        return $this->serve($user->signature_path, $user->signature_url, 'signature');
    }

    /**
     * Foto member.
     */
    public function photo(int $id): Response
    {
        $user = AqwaUser::findOrFail($id);

        return $this->serve($user->member_photo_path, $user->member_photo_url, 'photo');
    }

    protected function serve(?string $path, ?string $url, string $kind): Response
    {
        $data = SharedImage::contents($path, $url, (string) config('aqwa.public_url'));

        if ($data === null) {
            abort(404, 'Gambar tidak ditemukan.');
        }

        $mime = SharedImage::mimeFrom($path ?? $url ?? '');

        return response($data, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
