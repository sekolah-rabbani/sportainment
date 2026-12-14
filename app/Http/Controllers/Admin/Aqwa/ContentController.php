<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaFacility;
use App\Models\Aqwa\AqwaFaq;
use App\Models\Aqwa\AqwaHeroSlide;
use App\Models\Aqwa\AqwaOperatingHour;
use App\Models\Aqwa\AqwaPaymentMethod;
use App\Models\Aqwa\AqwaProgram;
use App\Models\Aqwa\AqwaProgramItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pengelolaan konten publik AQWA: fasilitas, FAQ, hero, program,
 * jam operasional, dan metode pembayaran.
 */
class ContentController extends Controller
{
    /* ==================================================================
     | FASILITAS
     | ================================================================== */

    public function facility()
    {
        $items = AqwaFacility::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.aqwa.content.facility', compact('items'));
    }

    public function facilityStore(Request $request)
    {
        $data = $this->validateFacility($request);
        $data['image'] = $this->storeImage($request, 'image', 'aqwa/facilities') ?? '';

        AqwaFacility::create($data);

        return back()->with('success', 'Fasilitas ditambahkan.');
    }

    public function facilityUpdate(Request $request, int $id)
    {
        $item = AqwaFacility::findOrFail($id);
        $data = $this->validateFacility($request);

        $newImage = $this->storeImage($request, 'image', 'aqwa/facilities');

        if ($newImage) {
            $data['image'] = $newImage;
        }

        $item->update($data);

        return back()->with('success', 'Fasilitas diperbarui.');
    }

    public function facilityDestroy(int $id)
    {
        AqwaFacility::findOrFail($id)->delete();

        return back()->with('success', 'Fasilitas dihapus.');
    }

    protected function validateFacility(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:4096'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'label.required' => 'Nama fasilitas wajib diisi.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        unset($data['image']);

        return $data;
    }

    /* ==================================================================
     | FAQ
     | ================================================================== */

    public function faq()
    {
        $items = AqwaFaq::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.aqwa.content.faq', compact('items'));
    }

    public function faqStore(Request $request)
    {
        AqwaFaq::create($this->validateFaq($request));

        return back()->with('success', 'FAQ ditambahkan.');
    }

    public function faqUpdate(Request $request, int $id)
    {
        AqwaFaq::findOrFail($id)->update($this->validateFaq($request));

        return back()->with('success', 'FAQ diperbarui.');
    }

    public function faqDestroy(int $id)
    {
        AqwaFaq::findOrFail($id)->delete();

        return back()->with('success', 'FAQ dihapus.');
    }

    protected function validateFaq(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'question.required' => 'Pertanyaan wajib diisi.',
            'answer.required' => 'Jawaban wajib diisi.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /* ==================================================================
     | HERO & BANNER
     | ================================================================== */

    public function hero()
    {
        $items = AqwaHeroSlide::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.aqwa.content.hero', compact('items'));
    }

    public function heroStore(Request $request)
    {
        $data = $this->validateHero($request);
        $image = $this->storeImage($request, 'image', 'aqwa/hero');

        if ($image) {
            $data['image'] = $image;
            $data['image_url'] = asset($image);
        } else {
            $data['image'] = '';
        }

        AqwaHeroSlide::create($data);

        return back()->with('success', 'Slide hero ditambahkan.');
    }

    public function heroUpdate(Request $request, int $id)
    {
        $item = AqwaHeroSlide::findOrFail($id);
        $data = $this->validateHero($request);

        $newImage = $this->storeImage($request, 'image', 'aqwa/hero');

        if ($newImage) {
            $data['image'] = $newImage;
            $data['image_url'] = asset($newImage);
        }

        $item->update($data);

        return back()->with('success', 'Slide hero diperbarui.');
    }

    public function heroDestroy(int $id)
    {
        AqwaHeroSlide::findOrFail($id)->delete();

        return back()->with('success', 'Slide hero dihapus.');
    }

    protected function validateHero(Request $request): array
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:photo,banner'],
            'image' => ['nullable', 'image', 'max:6144'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'eyebrow' => ['nullable', 'string', 'max:255'],
            'heading_line_1' => ['nullable', 'string', 'max:255'],
            'heading_line_2' => ['nullable', 'string', 'max:255'],
            'blurb' => ['nullable', 'string', 'max:1000'],
            'primary_label' => ['nullable', 'string', 'max:255'],
            'primary_url' => ['nullable', 'string', 'max:255'],
            'secondary_label' => ['nullable', 'string', 'max:255'],
            'secondary_url' => ['nullable', 'string', 'max:255'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'link_aria_label' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        unset($data['image']);

        return $data;
    }

    /* ==================================================================
     | PROGRAM
     | ================================================================== */

    public function program()
    {
        $items = AqwaProgram::with('items')->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.aqwa.content.program', compact('items'));
    }

    public function programStore(Request $request)
    {
        $data = $this->validateProgram($request);

        $program = AqwaProgram::create($data);

        $this->syncProgramItems($program, $request);

        return back()->with('success', 'Program ditambahkan.');
    }

    public function programUpdate(Request $request, int $id)
    {
        $program = AqwaProgram::findOrFail($id);

        $program->update($this->validateProgram($request));

        $this->syncProgramItems($program, $request);

        return back()->with('success', 'Program diperbarui.');
    }

    public function programDestroy(int $id)
    {
        $program = AqwaProgram::findOrFail($id);
        $program->items()->delete();
        $program->delete();

        return back()->with('success', 'Program dihapus.');
    }

    protected function validateProgram(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama program wajib diisi.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /**
     * Item program dikirim sebagai dua array paralel: activities[] dan reps[].
     */
    protected function syncProgramItems(AqwaProgram $program, Request $request): void
    {
        $activities = (array) $request->input('activities', []);
        $reps = (array) $request->input('reps', []);

        $program->items()->delete();

        $order = 0;

        foreach ($activities as $i => $activity) {
            $activity = trim((string) $activity);

            if ($activity === '') {
                continue;
            }

            AqwaProgramItem::create([
                'program_id' => $program->id,
                'activity' => $activity,
                'reps' => trim((string) ($reps[$i] ?? '')) ?: null,
                'sort_order' => $order++,
            ]);
        }
    }

    /* ==================================================================
     | JAM OPERASIONAL
     | ================================================================== */

    public function hours()
    {
        $items = AqwaOperatingHour::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.aqwa.content.hours', compact('items'));
    }

    public function hoursStore(Request $request)
    {
        AqwaOperatingHour::create($this->validateHours($request));

        return back()->with('success', 'Jam operasional ditambahkan.');
    }

    public function hoursUpdate(Request $request, int $id)
    {
        AqwaOperatingHour::findOrFail($id)->update($this->validateHours($request));

        return back()->with('success', 'Jam operasional diperbarui.');
    }

    public function hoursDestroy(int $id)
    {
        AqwaOperatingHour::findOrFail($id)->delete();

        return back()->with('success', 'Jam operasional dihapus.');
    }

    protected function validateHours(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i'],
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'min:0', 'max:6'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'label.required' => 'Label wajib diisi.',
            'open_time.required' => 'Jam buka wajib diisi.',
            'close_time.required' => 'Jam tutup wajib diisi.',
        ]);

        $data['days'] = array_values(array_map('intval', (array) ($data['days'] ?? [])));
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        // Normalisasi jam supaya selalu H:i (mis. "16" → "16:00").
        $data['open_time'] = \App\Models\Aqwa\AqwaOperatingHour::normalizeTime($data['open_time']) ?? '07:00';
        $data['close_time'] = \App\Models\Aqwa\AqwaOperatingHour::normalizeTime($data['close_time']) ?? '20:00';

        return $data;
    }

    /* ==================================================================
     | METODE PEMBAYARAN
     | ================================================================== */

    public function payment()
    {
        $items = AqwaPaymentMethod::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.aqwa.content.payment', compact('items'));
    }

    public function paymentStore(Request $request)
    {
        $data = $this->validatePayment($request);
        $data['logo'] = $this->storeImage($request, 'logo', 'aqwa/payments');

        AqwaPaymentMethod::create($data);

        return back()->with('success', 'Metode pembayaran ditambahkan.');
    }

    public function paymentUpdate(Request $request, int $id)
    {
        $item = AqwaPaymentMethod::findOrFail($id);
        $data = $this->validatePayment($request);

        $newLogo = $this->storeImage($request, 'logo', 'aqwa/payments');

        if ($newLogo) {
            $data['logo'] = $newLogo;
        }

        $item->update($data);

        return back()->with('success', 'Metode pembayaran diperbarui.');
    }

    public function paymentDestroy(int $id)
    {
        AqwaPaymentMethod::findOrFail($id)->delete();

        return back()->with('success', 'Metode pembayaran dihapus.');
    }

    protected function validatePayment(Request $request): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'type' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'description' => ['nullable', 'string', 'max:255'],
            'group_key' => ['nullable', 'string', 'max:20'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['nullable', 'string', 'max:255'],
            'merchant_name' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_visible' => ['nullable', 'boolean'],
            'is_available' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'code.required' => 'Kode metode wajib diisi.',
            'name.required' => 'Nama metode wajib diisi.',
        ]);

        $data['is_visible'] = $request->boolean('is_visible');
        $data['is_available'] = $request->boolean('is_available');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        unset($data['logo']);

        return $data;
    }

    /* ==================================================================
     | UTIL
     | ================================================================== */

    /**
     * URL gambar konten AQWA.
     *
     * File gambar disimpan di project aqwa-stagging (public/assets/img/...),
     * jadi kalau tidak ada di project ini, arahkan ke situs publik AQWA.
     */
    public static function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (is_file(public_path($path))) {
            return asset($path);
        }

        return rtrim((string) config('aqwa.public_url'), '/').'/'.ltrim($path, '/');
    }

    /**
     * Simpan gambar ke public/assets/img/{folder} dan kembalikan path relatif.
     */
    protected function storeImage(Request $request, string $field, string $folder): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);

        if (! $file || ! $file->isValid()) {
            return null;
        }

        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = $name.'-'.Str::random(6).'.'.$ext;

        $dir = public_path('assets/img/'.$folder);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file->move($dir, $filename);

        return 'assets/img/'.$folder.'/'.$filename;
    }
}
