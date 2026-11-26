{{-- V10-P1: who this shift is credited to.

     Admins book on each other's behalf, so this is chosen per row rather than
     taken from whoever is signed in. An existing row shows the person already
     stored against it; a new row starts on the signed-in user. --}}
<div class="mt-2">
    <label class="block text-xs font-medium mb-1 text-gray-600">Booked by</label>
    <select class="w-full border rounded px-2 py-1"
            x-model="assignedGuards[date][i-1].bookedBy"
            @change="queueSaveRow(date, i-1)"
            :disabled="!canAssign">
        <option value="">— not set —</option>
        @foreach(\App\Models\User::shiftBookers() as $booker)
            <option value="{{ $booker->id }}">{{ $booker->name }}</option>
        @endforeach
    </select>
</div>
