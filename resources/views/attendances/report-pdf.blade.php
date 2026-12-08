<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Absensi Semester</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }

        h1,
        p {
            margin: 0 0 6px;
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        th,
        td {
            border: 1px solid #444;
            padding: 6px;
        }

        th {
            background: #e5e7eb;
        }

        .number {
            text-align: center;
        }
    </style>
</head>

<body>
    <h1>Rekapitulasi Absensi Semester</h1>
    <p>{{ $school->nama_sekolah }}</p>
    <p>Tahun Ajaran {{ $activeYear->tahun_ajaran }} semester {{ $activeYear->semester }}</p>

    <table>
        <thead>
            <tr>
                <th>Kelas</th>
                <th>No</th>
                <th>Nama Siswa</th>
                <th>NISN</th>
                <th>Sakit</th>
                <th>Izin</th>
                <th>Alfa</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData as $className => $students)
                @foreach($students as $index => $student)
                    <tr>
                        <td>{{ $className }}</td>
                        <td class="number">{{ $index + 1 }}</td>
                        <td>{{ $student['nama'] }}</td>
                        <td>{{ $student['nisn'] ?? '-' }}</td>
                        <td class="number">{{ $student['sakit'] }}</td>
                        <td class="number">{{ $student['izin'] }}</td>
                        <td class="number">{{ $student['alfa'] }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</body>

</html>
