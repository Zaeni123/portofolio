# README

Proyek: Website Portofolio Pribadi (Laravel)

Deskripsi singkat: Implementasi struktur Laravel lengkap (routes, controller, model, migration, views Blade) untuk website portofolio pribadi dengan fitur search dan form kontak yang menyimpan pesan ke database. Styling menggunakan Bootstrap 5 (CDN) — desain clean & responsif.

---

## Prasyarat
- PHP >= 8.1
- Composer
- Laravel 10+
- Database (MySQL / MariaDB / SQLite)

## Cara pakai singkat
1. `composer install`
2. copy `.env.example` menjadi `.env` dan atur DB
3. `php artisan key:generate`
4. `php artisan migrate`
5. `php artisan storage:link` (untuk foto portfolio)
6. `php artisan serve`

---

## Struktur file penting (ringkasan)

```
app/
  Http/
    Controllers/
      HomeController.php
      PortfolioController.php
      ContactController.php
  Models/
    Portfolio.php
    Message.php
database/
  migrations/
    2025_xx_xx_create_portfolio_table.php
    2025_xx_xx_create_messages_table.php
  seeders/
    PortfolioSeeder.php
resources/
  views/
    layouts/app.blade.php
    home.blade.php
    about.blade.php
    portfolio/index.blade.php
    portfolio/show.blade.php
    contact.blade.php
routes/web.php

```

---

## routes/web.php

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ContactController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');

// Portfolio
Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
Route::get('/portfolio/{portfolio}', [PortfolioController::class, 'show'])->name('portfolio.show');

// Contact
Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

```

---

## app/Models/Portfolio.php

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Portfolio extends Model
{
    protected $table = 'portfolio';
    protected $fillable = ['kategori','judul','deskripsi','foto'];
}
```

## app/Models/Message.php

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'messages';
    protected $fillable = ['nama','email','pesan'];
}
```

---

## database/migrations/2025_01_01_000000_create_portfolio_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('portfolio', function (Blueprint $table) {
            $table->id();
            $table->string('kategori'); // Achievement, Experience, Project
            $table->string('judul');
            $table->text('deskripsi');
            $table->string('foto')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('portfolio');
    }
};
```

## database/migrations/2025_01_01_000001_create_messages_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('email');
            $table->text('pesan');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('messages');
    }
};
```

---

## app/Http/Controllers/HomeController.php

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Portfolio;

class HomeController extends Controller
{
    public function index()
    {
        // tampilkan 3 portofolio terbaru di home sebagai highlight
        $highlights = Portfolio::latest()->take(3)->get();
        return view('home', compact('highlights'));
    }

    public function about()
    {
        return view('about');
    }
}
```

## app/Http/Controllers/PortfolioController.php

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Portfolio;

class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');
        $kategori = $request->query('kategori');

        $query = Portfolio::query();

        if ($q) {
            $query->where(function($sub) use ($q) {
                $sub->where('judul','like','%'. $q .'%')
                    ->orWhere('deskripsi','like','%'. $q .'%');
            });
        }

        if ($kategori) {
            $query->where('kategori', $kategori);
        }

        $portfolios = $query->latest()->paginate(9)->withQueryString();

        return view('portfolio.index', compact('portfolios','q','kategori'));
    }

    public function show(Portfolio $portfolio)
    {
        return view('portfolio.show', compact('portfolio'));
    }
}
```

## app/Http/Controllers/ContactController.php

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Message;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'pesan' => 'required|string',
        ]);

        Message::create($data);

        return redirect()->route('contact.index')->with('success','Pesan berhasil dikirim. Terima kasih!');
    }
}
```

---

## resources/views/layouts/app.blade.php

```blade
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Portfolio')</title>
  <!-- Bootstrap 5 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* Gaya tambahan sederhana untuk tampilan elegan */
    body { background-color: #f8f9fa; }
    .navbar-brand { font-weight: 700; }
    .card-portfolio { border: none; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
      <a class="navbar-brand" href="{{ route('home') }}">Azmi Zaeni</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="nav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="{{ route('about') }}">About</a></li>
          <li class="nav-item"><a class="nav-link" href="{{ route('portfolio.index') }}">Portfolio</a></li>
          <li class="nav-item"><a class="nav-link" href="{{ route('contact.index') }}">Contact</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="py-5">
    <div class="container">
      @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif

      @yield('content')
    </div>
  </main>

  <footer class="py-4 bg-white mt-auto border-top">
    <div class="container text-center text-muted">© {{ date('Y') }} Azmi Zaeni — Designed clean & modern</div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
```

---

## resources/views/home.blade.php

```blade
@extends('layouts.app')
@section('title','Home')
@section('content')
<div class="row align-items-center">
  <div class="col-md-6">
    <h1>Halo — Saya Azmi Zaeni</h1>
    <p class="lead">Saya mahasiswa/pekerja (sesuaikan) di bidang Teknologi Rekayasa Perangkat Lunak. Saya tertarik pada pengembangan perangkat lunak, data, dan proyek-proyek digital.</p>
    <a href="{{ route('portfolio.index') }}" class="btn btn-primary me-2">Lihat Portofolio</a>
    <a href="{{ route('contact.index') }}" class="btn btn-outline-secondary">Hubungi Saya</a>
  </div>
  <div class="col-md-6 text-center">
    {{-- gambar profil placeholder --}}
    <img src="https://via.placeholder.com/320x320.png?text=Profile" class="img-fluid rounded-circle" alt="Profil">
  </div>
</div>

<hr class="my-5">

<h3>Highlight Kegiatan Terbaru</h3>
<div class="row g-3">
  @foreach($highlights as $p)
  <div class="col-md-4">
    <div class="card card-portfolio">
      @if($p->foto)
        <img src="{{ asset('storage/' . $p->foto) }}" class="card-img-top" alt="{{ $p->judul }}">
      @else
        <img src="https://via.placeholder.com/600x400.png?text=No+Image" class="card-img-top" alt="no image">
      @endif
      <div class="card-body">
        <h5 class="card-title">{{ $p->judul }}</h5>
        <p class="card-text">{{ Str::limit($p->deskripsi, 100) }}</p>
        <a href="{{ route('portfolio.show', $p) }}" class="stretched-link"></a>
      </div>
    </div>
  </div>
  @endforeach
</div>

@endsection
```

---

## resources/views/about.blade.php

```blade
@extends('layouts.app')
@section('title','About')
@section('content')
  <div class="row">
    <div class="col-md-8">
      <h2>Tentang Saya</h2>
      <p>Sampaikan perkenalan singkatmu di sini: latar pendidikan, minat di bidang IT (software developer), keterampilan, dan tujuan karier.</p>

      <h4>Skill</h4>
      <ul>
        <li>PHP & Laravel</li>
        <li>JavaScript (basic)</li>
        <li>HTML, CSS, Bootstrap</li>
        <li>Database, SQL</li>
      </ul>
    </div>
    <div class="col-md-4 text-center">
      <img src="https://via.placeholder.com/220x220.png?text=Profil" class="img-fluid rounded" alt="Profil">
    </div>
  </div>
@endsection
```

---

## resources/views/portfolio/index.blade.php

```blade
@extends('layouts.app')
@section('title','Portfolio')
@section('content')
  <div class="d-flex mb-4 justify-content-between align-items-center">
    <h2>Portofolio</h2>
    <form action="{{ route('portfolio.index') }}" method="GET" class="d-flex">
      <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control me-2" placeholder="Cari judul atau deskripsi...">
      <select name="kategori" class="form-select me-2">
        <option value="">Semua Kategori</option>
        <option value="Achievement" {{ (isset($kategori) && $kategori=='Achievement')? 'selected':'' }}>Achievement</option>
        <option value="Experience" {{ (isset($kategori) && $kategori=='Experience')? 'selected':'' }}>Experience</option>
        <option value="Project" {{ (isset($kategori) && $kategori=='Project')? 'selected':'' }}>Project</option>
      </select>
      <button class="btn btn-outline-primary">Cari</button>
    </form>
  </div>

  <div class="row g-3">
    @forelse($portfolios as $p)
      <div class="col-md-4">
        <div class="card card-portfolio">
          @if($p->foto)
            <img src="{{ asset('storage/' . $p->foto) }}" class="card-img-top" alt="{{ $p->judul }}">
          @else
            <img src="https://via.placeholder.com/600x400.png?text=No+Image" class="card-img-top" alt="no image">
          @endif
          <div class="card-body">
            <small class="text-muted">{{ $p->kategori }}</small>
            <h5 class="card-title">{{ $p->judul }}</h5>
            <p class="card-text">{{ Str::limit($p->deskripsi, 120) }}</p>
            <a href="{{ route('portfolio.show', $p) }}" class="btn btn-sm btn-primary">Detail</a>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12"><div class="alert alert-info">Belum ada portofolio.</div></div>
    @endforelse
  </div>

  <div class="mt-4">
    {{ $portfolios->links() }}
  </div>

@endsection
```

---

## resources/views/portfolio/show.blade.php

```blade
@extends('layouts.app')
@section('title',$portfolio->judul)
@section('content')
  <div class="row">
    <div class="col-md-8">
      <div class="card card-portfolio">
        @if($portfolio->foto)
          <img src="{{ asset('storage/' . $portfolio->foto) }}" class="card-img-top" alt="{{ $portfolio->judul }}">
        @endif
        <div class="card-body">
          <small class="text-muted">{{ $portfolio->kategori }}</small>
          <h3>{{ $portfolio->judul }}</h3>
          <p>{{ $portfolio->deskripsi }}</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <h5>Informasi</h5>
      <p><strong>Dibuat:</strong> {{ $portfolio->created_at->format('d M Y') }}</p>
      <a href="{{ route('portfolio.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
  </div>
@endsection
```

---

## resources/views/contact.blade.php

```blade
@extends('layouts.app')
@section('title','Contact')
@section('content')
  <div class="row">
    <div class="col-md-6">
      <h2>Kontak Saya</h2>
      <p>Isi form berikut untuk mengirim pesan. Saya akan membalas via email jika diperlukan.</p>

      <form action="{{ route('contact.store') }}" method="POST">
        @csrf
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Pesan</label>
          <textarea name="pesan" class="form-control" rows="5" required></textarea>
        </div>
        <button class="btn btn-primary">Kirim</button>
      </form>
    </div>

    <div class="col-md-6">
      <h4>Sosial Media</h4>
      <p>Follow Instagram saya: <a href="https://www.instagram.com/azmzaen" target="_blank">@azmzaen</a></p>

      <h4>Alamat (opsional)</h4>
      <p>Tambahkan alamat, email, atau link lain di sini.</p>
    </div>
  </div>
@endsection
```

---

## Upload foto portfolio (opsional admin)
Untuk memudahkan, Anda bisa membuat route dan controller untuk admin upload. Di proyek ini kami mengasumsikan foto di-upload melalui Tinker atau Admin panel terpisah. Jika ingin, tambahkan form upload dan endpoint store di `PortfolioController`:

Contoh sederhana (route POST /portfolio/upload) — bukan termasuk di spec asli tapi mudah ditambahkan.

---

## Seeder contoh (database/seeders/PortfolioSeeder.php)

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Portfolio;

class PortfolioSeeder extends Seeder
{
    public function run()
    {
        Portfolio::create([
            'kategori' => 'Project',
            'judul' => 'Website Sekolah',
            'deskripsi' => 'Membuat website sekolah menggunakan Laravel dan Bootstrap.',
            'foto' => null,
        ]);
    }
}
```

---

## Catatan teknis & tips
- Pastikan menjalankan `php artisan storage:link` agar berkas foto bisa diakses lewat `storage/` URL.
- Pagination menggunakan `paginate(9)` pada halaman portfolio; ubah sesuai kebutuhan.
- Search bar menggunakan parameter `q` dan `kategori`. Hasil mempertahankan query string menggunakan `withQueryString()`.
- Untuk SEO & performa, tambahkan meta tags, optimasi gambar, dan caching bila dibutuhkan.

---

Jika Anda ingin, saya bisa tambahkan: 
- Form admin untuk menambah/edit/delete portfolio (with file upload)
- Fitur export messages ke CSV
- Autentikasi admin menggunakan Breeze/Jetstream



