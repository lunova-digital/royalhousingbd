<?php

namespace Modules\Service\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Service\Models\Service;

/** Lift and Generator, to be edited in the admin (Site → Other services). Safe to re-run: existing services are left alone. */
class ServiceSeeder extends Seeder
{
    public const SERVICES = [
        'lift' => [
            'title' => 'Lift', 'title_bn' => 'লিফট',
            'summary' => 'Safe, quiet passenger lifts for residential and commercial buildings.',
            'summary_bn' => 'আবাসিক ও বাণিজ্যিক ভবনের জন্য নিরাপদ, নীরব যাত্রীবাহী লিফট।',
            'price' => 'Price on request', 'price_bn' => 'দাম জানতে যোগাযোগ করুন',
            'description' => "From a six-storey flat building to a hotel, we supply, install and service passenger lifts that are safe, quiet and built to last.\n\nShare the number of floors and expected traffic and we will recommend the right capacity and finish.",
            'description_bn' => "ছয়তলা ফ্ল্যাট ভবন থেকে হোটেল পর্যন্ত, আমরা নিরাপদ, নীরব ও টেকসই যাত্রীবাহী লিফট সরবরাহ, স্থাপন ও সার্ভিস করি।\n\nকত তলা আর কতজন ব্যবহার করবেন জানান, আমরা সঠিক ধারণক্ষমতা ও ফিনিশ সুপারিশ করব।",
            'benefits' => ['Safety-certified equipment', 'Quiet, smooth ride', 'Installation and yearly maintenance', 'Custom cabin finishes'],
            'benefits_bn' => ['নিরাপত্তা-সনদপ্রাপ্ত যন্ত্রাংশ', 'নীরব ও মসৃণ যাত্রা', 'ইনস্টলেশন ও বার্ষিক রক্ষণাবেক্ষণ', 'পছন্দমতো কেবিন ফিনিশ'],
        ],
        'generator' => [
            'title' => 'Generator', 'title_bn' => 'জেনারেটর',
            'summary' => 'Silent diesel and gas standby generators, installed and serviced for buildings.',
            'summary_bn' => 'ভবনের জন্য নীরব ডিজেল ও গ্যাস স্ট্যান্ডবাই জেনারেটর, বসানো ও সার্ভিসসহ।',
            'price' => 'Price on request', 'price_bn' => 'দাম জানতে যোগাযোগ করুন',
            'description' => "Keep the lifts, pumps and lights running when the grid goes down. We help you pick the right capacity for your building, then supply, install and service the generator.\n\nTell us the load you need to cover and an advisor will suggest a size and share a quotation on WhatsApp.",
            'description_bn' => "গ্রিড চলে গেলেও লিফট, পাম্প আর বাতি চালু রাখুন। আপনার ভবনের জন্য সঠিক ক্ষমতা বাছাই করতে আমরা সাহায্য করি, তারপর জেনারেটর সরবরাহ, স্থাপন ও সার্ভিস করি।\n\nকতটুকু লোড চালাতে চান জানান, একজন পরামর্শক সাইজ বলে দেবেন এবং হোয়াটসঅ্যাপে কোটেশন পাঠাবেন।",
            'benefits' => ['Right-sized for your building', 'Silent, weather-proof canopy', 'Automatic changeover on request', 'Installation and scheduled servicing'],
            'benefits_bn' => ['আপনার ভবনের জন্য সঠিক ক্ষমতা', 'নীরব, আবহাওয়া-সহনশীল ক্যানোপি', 'চাইলে অটোমেটিক চেঞ্জওভার', 'ইনস্টলেশন ও নিয়মিত সার্ভিস'],
        ],
    ];

    public function run(): void
    {
        $order = (int) Service::query()->max('sort_order');
        foreach (self::SERVICES as $slug => $data) {
            $files = glob(public_path("images/services/{$slug}-*.webp")) ?: [];
            $hero = is_file(public_path("images/services/{$slug}-hero.webp")) ? "/images/services/{$slug}-hero.webp" : '';
            $gallery = array_values(array_map(fn ($f) => '/images/services/'.basename($f), array_filter($files, fn ($f) => ! str_contains($f, '-hero'))));
            $service = Service::query()->firstOrCreate(['slug' => $slug], $data + ['image' => $hero, 'gallery' => $gallery, 'active' => true, 'sort_order' => ++$order]);
            // The price line arrived after the first release: fill it for an existing service only while it is still blank.
            if (! $service->wasRecentlyCreated && trim((string) $service->price) === '' && trim((string) $service->price_bn) === '') {
                $service->update(['price' => $data['price'] ?? '', 'price_bn' => $data['price_bn'] ?? '']);
            }
        }
    }
}
