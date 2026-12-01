<!DOCTYPE html>
<html>
  <head>
    <meta charset="UTF-8">
    <title>Droidbuilders MOT Test Sheet</title>
    <style>
      body {
        font-family: Helvetica, Arial, sans-serif;
        font-size: 12px;
        color: #212529;
      }
      h1 {
        font-size: 20px;
        margin-bottom: 12px;
      }
      h2 {
        font-size: 16px;
        margin-bottom: 8px;
      }
      table.table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 16px;
      }
      table.table-bordered th,
      table.table-bordered td {
        border: 1px solid #dee2e6;
        padding: 6px 8px;
        vertical-align: top;
      }
      tr.table-danger td {
        background-color: #f5c6cb;
        font-weight: bold;
      }
    </style>
  </head>
  <body>
    <h1>{{ $club->name }} - MOT Test Sheet</h1>
    <table class="table table-bordered">
      <tr><td>Name</td><td width="75%"></td></tr>
      <tr><td>Droid Name</td><td></td></tr>
      <tr><td>Droid Type</td><td></td></tr>
      <tr><td>Build Material</td><td></td></tr>
      <tr><td>Voltage</td><td></td></tr>
      <tr><td>Drive System</td><td></td></tr>
      <tr><td>Control System</td><td></td></tr>
    </table>
    <hr>
    <h2>Notes</h2>
    <br><br>
    <br><br>
    <br><br>
    <br><br>
    <br><br>
    <br><br>
    <table class="table table-bordered">
      <tbody>
        @foreach ($sections as $section)
        <tr class="table-danger">
            <td>{{ $section->section_description }}</td>
            <td>Pass</td>
            <td>N/A</td>
            <td>Fail</td>
            <td width="50%">Notes</td>
        </tr>
            @foreach($lines[$section->id] as $line)
            <tr>
              <td>{{ $line->test_description }}</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            @endforeach
        @endforeach
      </tbody>
    </table>
  </body>
</html>
