<?php
include "db/mysql.php";
$id = $_REQUEST['st'];
if($id)
{
$custst="and current_status='$id'";
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename=CustomerData.xls');
header('Cache-Control: max-age=0');
?>
<html>
<head></head>
<body>
<table border="1">
<thead>
<tr style="background:#fff;">
<th>Sr No.</th>
<th>Customer Name</th>
<th>Loan Account</th>
<th>Product</th>
<th>Amount</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<? 
$sql = "SELECT * FROM customer_master where id!='' $custst order by id desc";
$result = mysqli_query($conn,$sql);
$i = 1;
while($row = mysqli_fetch_array($result)){
?>
<tr>
<td><?php echo $i;?></td>
<td><?php echo $row['customer_name'];?></td>
<td><?php echo $row['loan_no'];?></td>
<td><?php echo getprodutname($conn,$row['product_id']);?></td>
<td><?php echo $row['loan_amount'];?></td>
<td><?php echo getstatusname($conn,$row['current_status']);?></td>
</tr>
<?$i++;}?>
			</tbody>
			
			</table>
			
</body>
</html>

