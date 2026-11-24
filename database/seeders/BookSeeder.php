<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $categoryIds = Category::pluck('id', 'slug');

        $books = [
            // Fiksi
            ['fiksi', 'The Old Man and the Sea', 'Ernest Hemingway', '9780684801223', 'Scribner', 1952, 95000, 5, 463307, 'OL63073W', 'Kisah seorang nelayan tua yang menghadapi laut, kesabaran, dan martabat dalam perjuangan terakhirnya.'],
            ['fiksi', 'Animal Farm', 'George Orwell', '9780451526342', 'Signet Classics', 1945, 85000, 6, 11261770, 'OL1168007W', 'Fabel politik tentang sekelompok hewan yang membangun tatanan baru, lalu menghadapi godaan kekuasaan.'],
            ['fiksi', 'The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 'Scribner', 1925, 120000, 4, 10590366, 'OL468431W', 'Potret ambisi, cinta, dan kemewahan Amerika pada era 1920-an.'],
            ['fiksi', 'Nineteen Eighty-Four', 'George Orwell', '9780451524935', 'Signet Classics', 1949, 99000, 6, 9267242, 'OL1168083W', 'Dunia distopia tentang pengawasan, manipulasi informasi, dan kebebasan berpikir.'],
            ['fiksi', 'To Kill a Mockingbird', 'Harper Lee', '9780061120084', 'Harper Perennial', 1960, 135000, 4, 14351077, 'OL3140822W', 'Kisah masa kecil di Amerika Selatan yang menyoroti prasangka dan keberanian moral.'],
            ['fiksi', 'Pride and Prejudice', 'Jane Austen', '9780141439518', 'Penguin Classics', 1813, 89000, 4, 14348537, 'OL66554W', 'Romansa klasik tentang kelas sosial, kesalahpahaman, dan pertumbuhan karakter.'],
            ['fiksi', 'The Catcher in the Rye', 'J. D. Salinger', '9780316769488', 'Little, Brown and Company', 1951, 115000, 3, 9273490, 'OL3335245W', 'Suara remaja yang mencari makna di tengah dunia orang dewasa yang terasa palsu.'],

            // Novel
            ['novel', 'Laskar Pelangi', 'Andrea Hirata', '9789793062792', 'Bentang Pustaka', 2005, 89000, 8, 7079796, 'OL15302003W', 'Kisah persahabatan dan semangat belajar anak-anak Belitung di tengah keterbatasan.'],
            ['novel', 'Bumi Manusia', 'Pramoedya Ananta Toer', '9789799731234', 'Lentera Dipantara', 1980, 125000, 6, 6643692, 'OL307247W', 'Novel sejarah tentang pendidikan, cinta, dan ketidakadilan kolonial di awal abad ke-20.'],
            ['novel', 'Laut Bercerita', 'Leila S. Chudori', '9786024246945', 'Kepustakaan Populer Gramedia', 2017, 135000, 5, null, 'OL24205033W', 'Kisah persahabatan aktivis mahasiswa dan ingatan yang tetap hidup setelah kehilangan.'],
            ['novel', 'Norwegian Wood', 'Haruki Murakami', '9780099520290', 'Vintage', 1987, 145000, 4, 2237620, 'OL29357149W', 'Kisah cinta dan kehilangan yang tenang, intim, dan melankolis.'],
            ['novel', 'The Alchemist', 'Paulo Coelho', '9780061122415', 'HarperOne', 1988, 105000, 7, 7414780, 'OL796465W', 'Perjalanan seorang pemuda mengejar mimpi dan memahami arti takdir.'],
            ['novel', 'The Silent Patient', 'Alex Michaelides', '9781250301697', 'Celadon Books', 2019, 150000, 4, 9407338, 'OL19096402W', 'Thriller psikologis tentang seniman yang berhenti berbicara setelah sebuah kejadian tragis.'],
            ['novel', 'The Hobbit', 'J. R. R. Tolkien', '9780547928227', 'Mariner Books', 1937, 140000, 5, 14627509, 'OL27482W', 'Petualangan seorang hobbit melintasi dunia penuh naga, misteri, dan keberanian kecil.'],
            ['novel', 'The Lord of the Rings', 'J. R. R. Tolkien', '9780544003415', 'Houghton Mifflin', 1954, 245000, 4, 14625765, 'OL27448W', 'Epos fantasi tentang persahabatan dan perjuangan melawan kegelapan.'],
            ['novel', 'Dune', 'Frank Herbert', '9780441172719', 'Ace Books', 1965, 165000, 4, 11481354, 'OL893414W', 'Fiksi ilmiah epik tentang politik, ekologi, dan takdir di planet gurun.'],
            ['novel', 'Foundation', 'Isaac Asimov', '9780553293357', 'Spectra', 1951, 135000, 3, 14612610, 'OL46125W', 'Visi masa depan tentang ilmu pengetahuan yang berusaha menyelamatkan peradaban.'],
            ['novel', "Harry Potter and the Sorcerer's Stone", 'J. K. Rowling', '9780590353427', 'Scholastic', 1997, 155000, 7, 15155833, 'OL82563W', 'Awal petualangan seorang anak di sekolah sihir dan dunia yang penuh rahasia.'],

            // Cerpen
            ['cerpen', 'Interpreter of Maladies', 'Jhumpa Lahiri', '9780007381647', 'HarperCollins', 1999, 125000, 3, 4915588, 'OL2001058W', 'Sembilan cerita tentang identitas, jarak budaya, dan keretakan kecil dalam hubungan manusia.'],
            ['cerpen', 'The Illustrated Man', 'Ray Bradbury', '9780062079978', 'Harper Perennial', 1951, 110000, 3, null, 'OL103128W', 'Kumpulan cerita fiksi ilmiah yang memikat tentang manusia dan teknologi.'],

            // Puisi
            ['puisi', 'Milk and Honey', 'Rupi Kaur', '9781449483135', 'Andrews McMeel Publishing', 2014, 95000, 5, 8743595, 'OL17606111W', 'Kumpulan puisi dan ilustrasi tentang luka, cinta, kehilangan, dan pemulihan.'],
            ['puisi', 'The Prophet', 'Kahlil Gibran', '9780394404288', 'Alfred A. Knopf', 1923, 90000, 4, 418324, 'OL318900W', 'Prosa puitis tentang cinta, kebebasan, pekerjaan, dan makna kehidupan.'],

            // Komik dan Manga
            ['komik-dan-manga', 'Persepolis', 'Marjane Satrapi', '9780375714573', 'Pantheon', 2000, 175000, 4, 12648909, 'OL20715162W', 'Memoar grafis tentang masa kecil di Iran selama perubahan politik besar.'],
            ['komik-dan-manga', 'One Piece, Vol. 1', 'Eiichiro Oda', '9781421536255', 'Viz Media', 1997, 65000, 6, 1020563, 'OL15608891W', 'Awal petualangan bajak laut muda yang bercita-cita menemukan harta legendaris.'],

            // Pendidikan & pelajaran
            ['pendidikan', 'Pedagogy of the Oppressed', 'Paulo Freire', '9781501314131', 'Bloomsbury Academic', 1970, 135000, 3, 99306, 'OL1870518W', 'Pemikiran kritis tentang pendidikan sebagai praktik pembebasan dan dialog.'],
            ['buku-pelajaran', 'Introduction to Algorithms', 'Thomas H. Cormen', '9780262531962', 'MIT Press', 2001, 345000, 3, 2341462, 'OL4781294W', 'Buku teks komprehensif tentang algoritma, struktur data, dan analisis komputasi.'],

            // Referensi
            ['referensi', 'The Elements of Style', 'William Strunk Jr. & E. B. White', '9780205309023', 'Longman', 1959, 75000, 5, 10515358, 'OL38285W', 'Panduan ringkas dan klasik tentang penulisan bahasa Inggris yang jelas.'],

            // Teknologi
            ['teknologi-dan-komputer', 'Clean Code', 'Robert C. Martin', '9780132350884', 'Prentice Hall', 2008, 285000, 4, 8065615, 'OL17618370W', 'Prinsip menulis kode yang mudah dibaca, dirawat, dan diuji.'],
            ['teknologi-dan-komputer', 'The Pragmatic Programmer', 'Andrew Hunt & David Thomas', '9780135957035', 'Pearson', 1999, 295000, 3, 10143650, 'OL5748544W', 'Panduan praktis menjadi pengembang perangkat lunak yang efektif dan adaptif.'],

            // Ilmu pengetahuan
            ['ilmu-pengetahuan', 'A Brief History of Time', 'Stephen Hawking', '9780553380163', 'Bantam', 1988, 145000, 4, 10432365, 'OL1892617W', 'Pengantar populer tentang waktu, ruang, lubang hitam, dan asal alam semesta.'],
            ['ilmu-pengetahuan', 'Cosmos', 'Carl Sagan', '9780345539434', 'Ballantine Books', 1980, 165000, 3, null, 'OL15829966W', 'Perjalanan ilmiah dan filosofis tentang alam semesta serta tempat manusia di dalamnya.'],

            // Sejarah
            ['sejarah', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', '9780062316097', 'Harper', 2011, 175000, 5, 8634250, 'OL17075811W', 'Sejarah besar umat manusia dari perburuan hingga peradaban digital.'],
            ['sejarah', 'Guns, Germs, and Steel', 'Jared Diamond', '9780393317558', 'W. W. Norton', 1997, 185000, 3, 7884018, 'OL276558W', 'Analisis tentang geografi, kekuasaan, dan ketimpangan peradaban dunia.'],
            ['sejarah', 'Homo Deus: A Brief History of Tomorrow', 'Yuval Noah Harari', '9780062464316', 'Harper', 2016, 175000, 4, null, 'OL17641518W', 'Refleksi tentang masa depan manusia, teknologi, dan pencarian makna.'],

            // Agama
            ['agama', 'The Study Quran', 'Seyyed Hossein Nasr (Editor)', '9780061125867', 'HarperOne', 2015, 295000, 3, 12778208, 'OL20018527W', 'Terjemahan dan tafsir Al-Qur\'an dalam bahasa Inggris dengan catatan akademik.'],
            ['agama', 'Mere Christianity', 'C. S. Lewis', '9780060652920', 'HarperOne', 1952, 125000, 4, null, 'OL71056W', 'Penjelasan rasional tentang iman Kristen yang ditulis dengan gaya refleksi personal.'],

            // Filsafat
            ['filsafat', 'Meditations', 'Marcus Aurelius', '9780140449334', 'Penguin Classics', 180, 95000, 5, 13202688, 'OL28521353W', 'Catatan pribadi seorang kaisar Romawi tentang disiplin diri dan ketenangan batin.'],
            ['filsafat', 'The Republic', 'Plato', '9780140455113', 'Penguin Classics', null, 115000, 4, null, 'OL51831W', 'Dialog klasik tentang keadilan, pendidikan, dan struktur masyarakat ideal.'],

            // Psikologi
            ['psikologi', 'Thinking, Fast and Slow', 'Daniel Kahneman', '9780374533557', 'Farrar, Straus and Giroux', 2011, 175000, 4, 13290711, 'OL15992072W', 'Dua sistem berpikir manusia dan cara keduanya memengaruhi keputusan sehari-hari.'],
            ['psikologi', "Man's Search for Meaning", 'Viktor E. Frankl', '9780807014295', 'Beacon Press', 1946, 115000, 4, 8516506, 'OL1268413W', 'Kisah dan refleksi tentang makna hidup yang bertahan bahkan dalam penderitaan.'],

            // Ekonomi & bisnis
            ['ekonomi-dan-bisnis', 'The Psychology of Money', 'Morgan Housel', '9780857197689', 'Harriman House', 2020, 125000, 6, 10389354, 'OL21640039W', 'Dua puluh pelajaran tentang perilaku manusia dan keputusan keuangan.'],
            ['ekonomi-dan-bisnis', 'Rich Dad Poor Dad', 'Robert T. Kiyosaki', '9781612680194', 'Plata Publishing', 1997, 105000, 5, 8315603, 'OL44807085W', 'Perbandingan dua cara berpikir tentang uang, aset, dan kebebasan finansial.'],
            ['ekonomi-dan-bisnis', 'The Wealth of Nations', 'Adam Smith', '9780553585971', 'Bantam Classics', 1776, 165000, 3, 8243302, 'OL76825W', 'Karya klasik tentang pembagian kerja, pasar, dan kekayaan bangsa.'],
            ['ekonomi-dan-bisnis', 'The Lean Startup', 'Eric Ries', '9780307887894', 'Crown Business', 2011, 165000, 4, 7104760, 'OL16086010W', 'Pendekatan eksperimen dan iterasi untuk membangun bisnis dan produk baru.'],

            // Hukum
            ['hukum', 'The Concept of Law', 'H. L. A. Hart', '9780198761235', 'Oxford University Press', 1961, 235000, 3, 132440, 'OL21080380W', 'Kajian mendasar tentang hakikat hukum, aturan, dan kewajiban.'],

            // Sosial & politik
            ['sosial-dan-politik', 'The Prince', 'Niccolò Machiavelli', '9780140449150', 'Penguin Classics', 1532, 85000, 4, 12726168, 'OL1089297W', 'Risalah klasik tentang kekuasaan, kepemimpinan, dan realitas politik.'],

            // Biografi
            ['biografi', 'Becoming', 'Michelle Obama', '9781524763138', 'Crown', 2018, 195000, 4, 8824664, 'OL17930367W', 'Memoar tentang keluarga, identitas, pelayanan publik, dan kehidupan di Gedung Putih.'],
            ['biografi', 'Educated', 'Tara Westover', '9781984854858', 'Random House', 2018, 165000, 3, 8314077, 'OL18139176W', 'Memoar tentang pendidikan, kebebasan, dan keberanian meninggalkan dunia yang terisolasi.'],

            // Bahasa & sastra
            ['bahasa-dan-sastra', 'On Writing', 'Stephen King', '9781439156810', 'Scribner', 2000, 145000, 3, 9255939, 'OL81601W', 'Memoar dan panduan tentang menulis, membaca, serta membangun kebiasaan kreatif.'],

            // Kesehatan
            ['kesehatan', 'How Not to Die', 'Michael Greger', '9781250066114', 'Flatiron Books', 2015, 185000, 4, 7398330, 'OL17319629W', 'Panduan berbasis penelitian tentang pola makan dan pencegahan penyakit.'],
            ['kesehatan', 'Why We Sleep', 'Matthew Walker', '9781501144318', 'Scribner', 2017, 155000, 5, 8814155, 'OL20168133W', 'Penjelasan ilmiah tentang tidur dan dampaknya pada kesehatan serta performa.'],

            // Anak-anak
            ["anak-anak", "Charlotte's Web", 'E. B. White', '9780064400558', 'HarperCollins', 1952, 85000, 6, 8461797, 'OL483391W', 'Kisah persahabatan antara seekor babi dan laba-laba yang penuh kehangatan.'],
            ['anak-anak', 'Where the Wild Things Are', 'Maurice Sendak', '9780064431781', 'HarperTrophy', 1963, 75000, 6, 50842, 'OL2568879W', 'Petualangan imajinatif seorang anak yang mengunjungi negeri para monster.'],
            ['anak-anak', 'The Little Prince', 'Antoine de Saint-Exupéry', '9780156012195', 'Harcourt', 1943, 95000, 5, null, 'OL10263W', 'Cerita puitis tentang persahabatan, cinta, dan hal-hal penting yang tak terlihat.'],

            // Pengembangan diri
            ['pengembangan-diri', 'Atomic Habits', 'James Clear', '9780735211292', 'Avery', 2018, 155000, 7, 12539702, 'OL17930368W', 'Cara membangun kebiasaan kecil yang berdampak besar secara berkelanjutan.'],
            ['pengembangan-diri', 'Deep Work', 'Cal Newport', '9781455586691', 'Grand Central Publishing', 2016, 135000, 4, 7988607, 'OL17713267W', 'Argumen dan strategi tentang bekerja dengan fokus mendalam di era penuh gangguan.'],
            ['pengembangan-diri', 'Ikigai', 'Héctor García & Francesc Miralles', '9781786330895', 'Random House', 2016, 115000, 5, 11300391, 'OL19714233W', 'Penelusuran tradisi Jepang tentang tujuan hidup yang membuat hari terasa bermakna.'],

            // Seni
            ['seni-dan-budaya', 'The Story of Art', 'E. H. Gombrich', '9780714832470', 'Phaidon Press', 1950, 315000, 3, 538390, 'OL686193W', 'Pengantar klasik sejarah seni dari lukisan gua hingga seni modern.'],

            // Pertanian
            ['pertanian', 'The One-Straw Revolution', 'Masanobu Fukuoka', '9781590173138', 'New York Review Books', 1978, 145000, 3, null, 'OL4261633W', 'Filosofi dan praktik pertanian alami yang menghormati ritme ekosistem.'],

            // Geografi
            ['geografi', 'Prisoners of Geography', 'Tim Marshall', '9781501121470', 'Scribner', 2015, 145000, 4, 8900233, 'OL20010115W', 'Peta dan penjelasan tentang bagaimana geografi membentuk keputusan politik dunia.'],

            // Ensiklopedia
            ['ensiklopedia', 'The Cambridge Encyclopedia of Language', 'David Crystal', '9780521424431', 'Cambridge University Press', 1987, 325000, 2, null, 'OL114343W', 'Ensiklopedia bahasa manusia, mulai dari bunyi dan tulisan hingga perubahan sosial.'],
        ];

        foreach ($books as [$categorySlug, $title, $author, $isbn, $publisher, $year, $price, $stock, $coverId, $workKey, $description]) {
            if (! isset($categoryIds[$categorySlug])) {
                continue;
            }

            $coverUrl = $coverId
                ? "https://covers.openlibrary.org/b/id/{$coverId}-L.jpg"
                : "https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg";

            Book::updateOrCreate(
                ['isbn' => $isbn],
                [
                    'category_id' => $categoryIds[$categorySlug],
                    'title' => $title,
                    'slug' => Str::slug($title),
                    'author' => $author,
                    'publisher' => $publisher,
                    'publish_year' => $year,
                    'price' => $price,
                    'stock' => $stock,
                    'available_stock' => $stock,
                    'cover_url' => $coverUrl,
                    'description' => $description,
                    'reference_url' => "https://openlibrary.org/works/{$workKey}",
                    'status' => Book::STATUS_ACTIVE,
                ],
            );
        }
    }
}
