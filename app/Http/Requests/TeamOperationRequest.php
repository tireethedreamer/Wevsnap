<?php

namespace App\Http\Requests;

use App\Enums\TahapProgresPublik;
use App\Models\Penugasan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TeamOperationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');
        if ($task instanceof Penugasan) {
            abort_unless($task->pengguna_id === $this->user()?->id, 404);
        }

        return $this->user()?->aktif === true;
    }

    public function rules(): array
    {
        $roles = $this->user()->role === 'owner' ? ['owner', 'admin', 'editor'] : ['editor'];

        return match ($this->route()->getName()) {
            'tim.bookings.accept' => [
                'tanggal_final' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Jakarta')->toDateString()],
                'waktu_mulai' => ['required', 'date_format:H:i'],
                'waktu_selesai' => ['required', 'date_format:H:i', 'after:waktu_mulai'],
                'konfirmasi_manual' => ['accepted'],
            ],
            'tim.bookings.reject' => ['alasan_penolakan' => ['required', 'string', 'max:1000']],
            'tim.bookings.alternative' => ['tanggal_alternatif' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Jakarta')->toDateString()]],
            'tim.projects.store', 'tim.projects.update' => [
                'booking_id' => [$this->routeIs('tim.projects.store') ? 'required' : 'prohibited', 'integer', 'exists:booking,id'],
                'nama_proyek' => ['required', 'string', 'max:255'],
                'brief' => ['nullable', 'string', 'max:10000'],
                'keluaran_video' => ['nullable', 'string', 'max:5000'],
                'catatan' => ['nullable', 'string', 'max:5000'],
                'status_proyek' => ['required', Rule::in(['belum_dimulai', 'berjalan', 'selesai'])],
            ],
            'tim.assignments.store' => [
                'pengguna_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'editor')->where('aktif', true)],
                'tahap_publik' => ['required', Rule::enum(TahapProgresPublik::class)],
                'nama_tugas' => ['required', 'string', 'max:255'],
                'deskripsi' => ['nullable', 'string', 'max:5000'],
                'deadline' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:'.now('Asia/Jakarta')->format('Y-m-d H:i')],
                'checklist' => ['nullable', 'string', 'max:5000'],
            ],
            'tim.tasks.update' => [
                'status_pekerjaan' => ['required', Rule::in(['belum_dikerjakan', 'dikerjakan', 'selesai'])],
                'persentase_progres' => ['required', 'integer', 'between:0,100'],
                'catatan' => ['nullable', 'string', 'max:2000'],
            ],
            'tim.checklist.update' => ['selesai' => ['required', 'boolean']],
            'tim.results.store' => [
                'tautan_hasil' => ['required', 'string', 'max:2048', 'url:https', function ($attribute, $value, $fail) {
                    $parts = parse_url($value);
                    if (! $parts || isset($parts['user']) || isset($parts['pass']) || preg_match('/[\x00-\x20\x7f]/', $value)) {
                        $fail('Gunakan tautan HTTPS tanpa kredensial atau spasi.');
                    }
                }],
                'izin_diperiksa' => ['accepted'],
            ],
            'tim.results.deliver' => ['konfirmasi_manual' => ['accepted']],
            'tim.crew.store' => [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
                'role' => ['required', Rule::in($roles)],
                'aktif' => ['required', 'boolean'],
            ],
            'tim.crew.update' => [
                'name' => ['required', 'string', 'max:255'],
                'role' => ['required', Rule::in($roles)],
                'aktif' => ['required', 'boolean'],
            ],
            default => [],
        };
    }

    public function after(): array
    {
        return [function ($validator) {
            if (! $this->routeIs('tim.tasks.update') || $validator->errors()->isNotEmpty()) {
                return;
            }
            $status = $this->input('status_pekerjaan');
            $percent = $this->integer('persentase_progres');
            if (($status === 'selesai' && $percent !== 100) || ($status === 'belum_dikerjakan' && $percent !== 0) || ($status === 'dikerjakan' && ($percent < 1 || $percent > 99))) {
                $validator->errors()->add('persentase_progres', 'Gunakan 0% untuk belum dikerjakan, 1–99% untuk dikerjakan, atau 100% untuk selesai.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.', 'max' => ':attribute maksimal :max karakter.',
            'accepted' => 'Konfirmasi manual wajib dicentang.', 'in' => 'Pilihan :attribute tidak valid.',
            'exists' => 'Data :attribute tidak tersedia atau tidak aktif.',
            'date_format' => 'Format :attribute tidak valid.', 'after' => ':attribute harus setelah :date.',
            'after_or_equal' => ':attribute tidak boleh sebelum :date.',
            'between' => ':attribute harus berada antara :min dan :max.',
            'url' => 'Gunakan tautan HTTPS yang valid.', 'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'unique' => ':attribute sudah digunakan.', 'boolean' => 'Pilihan :attribute tidak valid.',
        ];
    }
}
