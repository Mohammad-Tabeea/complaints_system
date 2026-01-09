<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Complaint History</title>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px; text-align: left; }
    </style>
</head>
<body>
<h2>Complaint ID: {{ $complaintId }}</h2>
<table>
    <thead>
    <tr>
        <th>Action</th>
        <th>Old Value</th>
        <th>New Value</th>
        <th>Description</th>
        <th>Done By</th>
        <th>Date</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($history as $h)
        <tr>
            <td>{{ $h['action_type'] }}</td>
            <td>{{ $h['old_value'] }}</td>
            <td>{{ $h['new_value'] }}</td>
            <td>{{ $h['description'] }}</td>
            <td>{{ $h['done_by'] }}</td>
            <td>{{ $h['date'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
