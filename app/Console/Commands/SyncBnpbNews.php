<?php

namespace App\Console\Commands;

use App\Services\BnpbNewsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('news:sync-bnpb')]
#[Description('Refresh cached BNPB disaster news from the official BNPB listing.')]
class SyncBnpbNews extends Command
{
    public function handle(BnpbNewsService $bnpbNews): int
    {
        $result = $bnpbNews->refresh();
        $count = count($result['items'] ?? []);
        $status = (string) ($result['status'] ?? 'unavailable');

        if ($status === 'available') {
            $this->info(sprintf('%d berita BNPB berhasil diperbarui ke cache.', $count));

            return self::SUCCESS;
        }

        if ($status === 'stale') {
            $this->warn(sprintf('Pembaruan BNPB gagal; tetap mempertahankan %d berita dari cache terakhir.', $count));

            return self::SUCCESS;
        }

        $this->warn('Pembaruan BNPB gagal dan belum ada cache terakhir yang tersimpan.');

        return self::SUCCESS;
    }
}
