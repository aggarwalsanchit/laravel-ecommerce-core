<?php
namespace App\Console\Commands;
use App\Services\RouteTestTransfers;
use Illuminate\Console\Command;
class RouteTestAccount extends Command {
 protected $signature='payments:bind-route-test-account {shop : Local shop ID} {account : Provider test linked account ID}';
 protected $description='Map an existing Razorpay test linked account to a verified third-party shop';
 public function handle(RouteTestTransfers $s):int {try{$s->bind((int)$this->argument('shop'),(string)$this->argument('account'));$this->info('Test account mapped; provider KYC and real bank settlement are not verified.');return self::SUCCESS;}catch(\Throwable $e){report($e);$this->error('Test account mapping failed. Check shop, provider access and account ID.');return self::FAILURE;}}
}
