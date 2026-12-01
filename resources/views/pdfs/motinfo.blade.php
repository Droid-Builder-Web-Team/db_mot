<!DOCTYPE html>
<html>
  <head>
    <meta charset="UTF-8">
    <title>Droidbuilders MOT Info</title>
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
    <h1>{{ $club->name }} - MOT Information</h1>
    <table class="table table-bordered">
      <tbody>
        @foreach ($sections as $section)
        <tr class="table-danger">
            <td>{{ $section->section_description }}</td>
            <td>{{ $section->section_long_description }}</td>
        </tr>
            @foreach($lines[$section->id] as $line)
            <tr>
              <td>{{ $line->test_description }}</td>
              <td>{{ $line->test_long_description }}</td>
            </tr>
            @endforeach
        @endforeach
      </tbody>
    </table>
  </body>
</html>
