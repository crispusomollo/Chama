@props(['headers'])

<div class="bg-white rounded-xl shadow overflow-hidden border border-gray-100">
    <div class="overflow-x-auto">
        <table class="w-full text-sm border-collapse text-left">
            <thead>
                <tr class="bg-gray-100 text-gray-600 font-bold border-b border-gray-200/50">
                    @foreach($headers as $header)
                        <th class="p-3.5 font-semibold tracking-wider text-xs uppercase">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>

