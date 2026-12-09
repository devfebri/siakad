<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Foto atau video tambahan sebuah berita: berkas unggahan (foto/mp4/webm) atau tautan YouTube/Vimeo. */
class BeritaMedia extends Model
{
    use \App\Concerns\BelongsToSekolah;

    /** Folder berkas, relatif terhadap public/. */
    public const DIR = 'storage/berita/media';

    protected $table = 'berita_media';
    protected $fillable = ['berita_id', 'jenis', 'file', 'url', 'keterangan', 'urutan'];

    public function berita()
    {
        return $this->belongsTo(Berita::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file ? asset(self::DIR.'/'.$this->file) : null;
    }

    /** Alamat penyemat (iframe) untuk tautan YouTube/Vimeo; null bila bukan tautan video. */
    public function getEmbedAttribute(): ?string
    {
        return $this->url ? self::embedDari($this->url) : null;
    }

    /** Gambar mini video YouTube (untuk kartu), null bila tidak tersedia. */
    public function getPosterAttribute(): ?string
    {
        if ($this->url && preg_match('~youtube(?:-nocookie)?\.com/embed/([\w-]{11})~', (string) $this->embed, $m)) {
            return "https://i.ytimg.com/vi/{$m[1]}/hqdefault.jpg";
        }

        return null;
    }

    public function path(): ?string
    {
        return $this->file ? public_path(self::DIR.'/'.$this->file) : null;
    }

    /** Ubah tautan YouTube (watch, youtu.be, shorts, embed) atau Vimeo menjadi alamat iframe; null bila tidak dikenali. */
    public static function embedDari(string $url): ?string
    {
        $url = trim($url);
        if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})(?:[?&#/].*)?$~i', $url, $m)) {
            return "https://www.youtube-nocookie.com/embed/{$m[1]}";
        }
        if (preg_match('~^https?://(?:www\.)?vimeo\.com/(?:video/)?(\d{6,12})(?:[?/#].*)?$~i', $url, $m)) {
            return "https://player.vimeo.com/video/{$m[1]}";
        }

        return null;
    }
}
