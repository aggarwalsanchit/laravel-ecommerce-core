@extends('frontend.layouts.app')
@section('title','Frequently Asked Questions')
@section('content')
<h1 class="text-2xl font-bold mb-5">Frequently Asked Questions</h1>@forelse($categories as $category)<section class="bg-white border rounded-lg p-5 mb-4"><h2 class="text-lg font-semibold mb-3">{{ $category->title }}</h2>@forelse($questions->get($category->id,collect()) as $faq)<details class="border-t py-3"><summary class="cursor-pointer font-medium">{{ $faq->question }}</summary><p class="whitespace-pre-wrap break-words mt-2">{{ $faq->answer }}</p></details>@empty<p>No questions published.</p>@endforelse</section>@empty<p>No FAQs published yet.</p>@endforelse
@endsection