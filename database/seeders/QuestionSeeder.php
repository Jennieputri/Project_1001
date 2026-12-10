<?php

namespace Database\Seeders;

use App\Models\QuestionTemplate;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    const QUESTIONS = [
        [
            'question' => 'Apa fungsi utama serat optik?',
            'option_a' => 'Mengirimkan data menggunakan cahaya',
            'option_b' => 'Menyimpan energi listrik',
            'option_c' => 'Mengubah suara menjadi panas',
            'option_d' => 'Memperkuat sinyal radio',
            'correct_option' => 'A',
        ],
        [
            'question' => 'Bagian serat optik tempat cahaya merambat disebut ...',
            'option_a' => 'Jacket',
            'option_b' => 'Core',
            'option_c' => 'Strength member',
            'option_d' => 'Tray',
            'correct_option' => 'B',
        ],
        [
            'question' => 'Lapisan yang memantulkan cahaya kembali ke core adalah ...',
            'option_a' => 'Buffer',
            'option_b' => 'Outer jacket',
            'option_c' => 'Cladding',
            'option_d' => 'Messenger wire',
            'correct_option' => 'C',
        ],
        [
            'question' => 'Apa keunggulan utama fiber optik dibanding kabel tembaga?',
            'option_a' => 'Selalu lebih mudah disambung',
            'option_b' => 'Tidak membutuhkan perangkat aktif',
            'option_c' => 'Tidak dapat mengalami redaman',
            'option_d' => 'Lebih kebal terhadap interferensi elektromagnetik',
            'correct_option' => 'D',
        ],
        [
            'question' => 'Jenis serat yang umum digunakan untuk jarak jauh dan kapasitas tinggi adalah ...',
            'option_a' => 'Single-mode',
            'option_b' => 'Multi-mode step index',
            'option_c' => 'Kabel coaxial',
            'option_d' => 'UTP',
            'correct_option' => 'A',
        ],
        [
            'question' => 'Alat yang digunakan untuk menyambung dua serat optik secara permanen adalah ...',
            'option_a' => 'Crimping tool',
            'option_b' => 'Fusion splicer',
            'option_c' => 'Punch down tool',
            'option_d' => 'Tone generator',
            'correct_option' => 'B',
        ],
        [
            'question' => 'OTDR digunakan untuk ...',
            'option_a' => 'Memotong kabel tembaga',
            'option_b' => 'Mengukur suhu ODP',
            'option_c' => 'Mengukur dan menemukan gangguan pada link fiber',
            'option_d' => 'Mendaftarkan pelanggan',
            'correct_option' => 'C',
        ],
        [
            'question' => 'Apa arti redaman (attenuation) pada jaringan optik?',
            'option_a' => 'Penambahan jumlah pelanggan',
            'option_b' => 'Perubahan alamat IP',
            'option_c' => 'Penguatan cahaya tanpa batas',
            'option_d' => 'Berkurangnya daya sinyal sepanjang jalur',
            'correct_option' => 'D',
        ],
        [
            'question' => 'Perangkat di sisi pelanggan yang mengubah sinyal optik menjadi layanan jaringan disebut ...',
            'option_a' => 'ONT/ONU',
            'option_b' => 'ODC',
            'option_c' => 'ODF',
            'option_d' => 'Closure',
            'correct_option' => 'A',
        ],
        [
            'question' => 'ONT pada FTTH umumnya dipasang di ...',
            'option_a' => 'Sentral utama saja',
            'option_b' => 'Lokasi pelanggan',
            'option_c' => 'Dalam tiang distribusi',
            'option_d' => 'Ruang server nasional',
            'correct_option' => 'B',
        ],
        [
            'question' => 'FTTH merupakan singkatan dari ...',
            'option_a' => 'Fast Transmission Through Hub',
            'option_b' => 'Fiber Trunk To Highway',
            'option_c' => 'Fiber To The Home',
            'option_d' => 'Frequency Through The Host',
            'correct_option' => 'C',
        ],
        [
            'question' => 'Pada topologi FTTH GPON, perangkat yang membagi sinyal optik pasif adalah ...',
            'option_a' => 'Router inti',
            'option_b' => 'Repeater listrik',
            'option_c' => 'Switch PoE',
            'option_d' => 'Splitter optik',
            'correct_option' => 'D',
        ],
        [
            'question' => 'Perangkat OLT biasanya berada di ...',
            'option_a' => 'Sentral/POP penyedia layanan',
            'option_b' => 'Rumah pelanggan',
            'option_c' => 'Dalam konektor SC',
            'option_d' => 'Ujung patch cord pelanggan',
            'correct_option' => 'A',
        ],
        [
            'question' => 'Urutan jalur FTTH yang paling tepat adalah ...',
            'option_a' => 'ONT–ODP–OLT–ODC',
            'option_b' => 'OLT–ODC–ODP–ONT',
            'option_c' => 'ODP–ONT–ODC–OLT',
            'option_d' => 'ODC–OLT–ONT–ODP',
            'correct_option' => 'B',
        ],
        [
            'question' => 'Apa fungsi ODP dalam jaringan akses FTTH?',
            'option_a' => 'Mengubah listrik AC ke DC',
            'option_b' => 'Menyimpan data pelanggan',
            'option_c' => 'Titik distribusi/terminasi kabel menuju pelanggan',
            'option_d' => 'Mengatur tagihan pelanggan',
            'correct_option' => 'C',
        ],
        [
            'question' => 'Mengapa splitter pada GPON disebut pasif?',
            'option_a' => 'Memiliki baterai cadangan',
            'option_b' => 'Menguatkan semua sinyal secara aktif',
            'option_c' => 'Terhubung ke genset',
            'option_d' => 'Membagi sinyal tanpa catu daya listrik',
            'correct_option' => 'D',
        ],
        [
            'question' => 'Mengapa kabel drop fiber perlu ditangani dengan hati-hati?',
            'option_a' => 'Serat kaca dapat patah dan radius tekuk memengaruhi redaman',
            'option_b' => 'Kabel selalu mengandung tegangan tinggi',
            'option_c' => 'Warna kabel mudah hilang',
            'option_d' => 'Kabel tidak bisa terkena udara',
            'correct_option' => 'A',
        ],
        [
            'question' => 'Kegiatan utama PT Telkom Akses berkaitan dengan jaringan telekomunikasi adalah ...',
            'option_a' => 'Memproduksi ponsel pelanggan',
            'option_b' => 'Membangun, mengelola, dan memelihara infrastruktur akses',
            'option_c' => 'Membuat aplikasi media sosial',
            'option_d' => 'Mengatur siaran televisi',
            'correct_option' => 'B',
        ],
        [
            'question' => 'Mengapa kualitas instalasi fiber penting bagi layanan Telkom Akses?',
            'option_a' => 'Agar warna ODP seragam',
            'option_b' => 'Supaya pelanggan tidak membutuhkan ONT',
            'option_c' => 'Kualitas sambungan dan jalur memengaruhi kestabilan layanan pelanggan',
            'option_d' => 'Untuk menghilangkan kebutuhan pengukuran',
            'correct_option' => 'C',
        ],
        [
            'question' => 'Sebelum aktivasi layanan FTTH, teknisi sebaiknya memastikan ...',
            'option_a' => 'Semua splitter dilepas',
            'option_b' => 'ONT dibiarkan mati',
            'option_c' => 'Kabel drop ditekuk tajam',
            'option_d' => 'Konektor bersih, jalur tersambung, dan level optik sesuai',
            'correct_option' => 'D',
        ],
    ];

    public function run(): void
    {
        if (QuestionTemplate::withTrashed()->exists())
        {
            return;
        }

        QuestionTemplate::create(['name' => 'Fiber Optik Dasar'])->questions()->createMany(self::QUESTIONS);
    }
}
