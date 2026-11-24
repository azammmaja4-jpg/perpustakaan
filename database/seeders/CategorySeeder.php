<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Fiksi', 'Karya naratif imajinatif dalam berbagai bentuk dan tema.'],
            ['Novel', 'Kisah panjang dengan alur, tokoh, dan konflik yang berkembang.'],
            ['Cerpen', 'Kumpulan kisah pendek dengan fokus pada satu momen atau gagasan.'],
            ['Puisi', 'Karya sastra padat yang menekankan irama, citraan, dan makna.'],
            ['Komik dan Manga', 'Cerita bergambar dari berbagai tradisi komik dunia.'],
            ['Pendidikan', 'Buku tentang teori, praktik, dan pemikiran pendidikan.'],
            ['Buku Pelajaran', 'Buku pendamping pembelajaran untuk sekolah dan perguruan tinggi.'],
            ['Referensi', 'Buku rujukan, panduan penulisan, dan sumber pengetahuan umum.'],
            ['Teknologi dan Komputer', 'Pemrograman, rekayasa perangkat lunak, dan teknologi digital.'],
            ['Ilmu Pengetahuan', 'Sains dasar, astronomi, biologi, fisika, dan eksplorasi ilmiah.'],
            ['Sejarah', 'Peristiwa, peradaban, dan perkembangan umat manusia.'],
            ['Agama', 'Teks, tafsir, dan pemikiran keagamaan.'],
            ['Filsafat', 'Pemikiran tentang etika, pengetahuan, politik, dan eksistensi.'],
            ['Psikologi', 'Perilaku manusia, proses berpikir, emosi, dan kesehatan mental.'],
            ['Ekonomi dan Bisnis', 'Keuangan, kewirausahaan, manajemen, dan pasar.'],
            ['Hukum', 'Teori hukum, tata negara, dan keadilan.'],
            ['Sosial dan Politik', 'Masyarakat, kekuasaan, kebijakan, dan dinamika publik.'],
            ['Biografi', 'Kisah hidup, memoar, dan pengalaman personal.'],
            ['Bahasa dan Sastra', 'Bahasa, penulisan kreatif, dan kajian sastra.'],
            ['Kesehatan', 'Gizi, kedokteran, tidur, kebugaran, dan gaya hidup sehat.'],
            ['Anak-anak', 'Buku cerita dan pengembangan imajinasi untuk pembaca muda.'],
            ['Pengembangan Diri', 'Kebiasaan, produktivitas, fokus, dan pertumbuhan pribadi.'],
            ['Seni dan Budaya', 'Sejarah seni, estetika, dan praktik budaya.'],
            ['Pertanian', 'Pertanian alami, pangan, dan praktik bercocok tanam.'],
            ['Geografi', 'Ruang, wilayah, peta, dan pengaruh geografi terhadap dunia.'],
            ['Ensiklopedia', 'Kumpulan pengetahuan terstruktur dengan cakupan luas.'],
        ];

        foreach ($categories as [$name, $description]) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description],
            );
        }
    }
}
