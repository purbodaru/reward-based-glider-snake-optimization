<?php
include "info.php";
$nvar = 30; //5
$fungsi = 1;
$agentpos = array();
$agentscore = array();
$bentang = array();
$agentbest = array();
$agentworst = array();
$kandidat1 = array();
$kandidat2 = array();
$leader = array();
$reward = array();

$searchspacemin = array();
$searchspacemax = array();

for($i=0;$i<$nvar;$i++)
{
	$searchspacemin[$i] = -100;
	$searchspacemax[$i] = 100;
	$bentang[$i] =  $searchspacemax[$i] - $searchspacemin[$i];
}


//menentukan populasi awal
for($i=0;$i<$npopulasi;$i++)
{
	for($j=0;$j<$nvar;$j++)
	{
		$agentpos[$i][$j] = $searchspacemin[$j] + ((rand(0, 100)/100) * $bentang[$j]);
	}	
	$fitness = hitungfitness($agentpos[$i], $nvar);
	$agentscore[$i] = $fitness;		
	if($i == 0)
	{
		$agentbest = $agentpos[$i];
		$globalbest = $agentscore[$i];
	}
	else
	{
		if($agentscore[$i] < $globalbest)
		{
			$agentbest = $agentpos[$i];
			$globalbest = $agentscore[$i];			
		}
	}
	$reward[$i][0] = 1;
	$reward[$i][1] = 1;
	$reward[$i][2] = 1;
}

//iterasi
for($t=1;$t<=$maxiterasi;$t++)
{
	//sortir solusi
	for($i=0;$i<$npopulasi - 1;$i++)
	{
		for($j=$i+1;$j<$npopulasi;$j++)
		{
			if($agentscore[$i]>$agentscore[$j])
			{
				$bufagent = $agentpos[$i];
				$bufscore = $agentscore[$i];
				$agentpos[$i] = $agentpos[$j];
				$agentscore[$i] = $agentscore[$j];
				$agentpos[$j] = $bufagent;
				$agentscore[$j] = $bufscore;
			}
		}
	}
	$agentbest = $agentpos[0];
	$globalbest = $agentscore[0];		
	
	$a = 1 - ($t/$maxiterasi);
	
	for($i=1;$i<$npopulasi;$i++)
	{
		//mengambil agen acak dan mengurutkan
		for($k=0;$k<3;$k++)
			$id[$k] = rand(0, $npopulasi - 1);
		for($k=0;$k<2;$k++)
		{
			for($l=$k+1;$l<3;$l++)
			{
				if($id[$k]>$id[$l])
				{
					$buf = $id[$k];
					$id[$k] = $id[$l];
					$id[$l] = $buf;
				}
			}
		}
		
		$threshold1 = $reward[$i][0] / ($reward[$i][0] + $reward[$i][1] + $reward[$i][2]);	
		$threshold2 = ($reward[$i][0] + $reward[$i][1]) / ($reward[$i][0] + $reward[$i][1] + $reward[$i][2]);
		$acak = rand(0,100)/100;
		
		for($j=0;$j<$nvar;$j++)
		{			
			if($acak < $threshold1)
			{
				$chainindex = ($id[0]+1)/$npopulasi;
				if($agentscore[$i] == 0)
					$led_d = 0;
				else
					$led_d = $globalbest / $agentscore[$i];	
				
				if($agentscore[$id[2]] == 0)
					$nled_d = 0;
				else
					$nled_d = $agentscore[$id[1]] / $agentscore[$id[2]];
				$kandidat[$j] = $chainindex * $agentpos[$id[0]][$j] + $a * ($led_d + $nled_d);				
			}
			else
			{
				if($acak < $threshold2)
				{
					$dcl = $agentbest[$j] - $agentpos[$i][$j];
					$dpl = $agentpos[$i-1][$j] - $agentpos[$i][$j];
					$kandidat[$j] = $agentpos[$i][$j] + $a * ($dcl + $dpl);	
				}
				else
					$kandidat[$j] = $agentbest[$j] + ($agentbest[$j] - $agentpos[$i][$j]) * $a;
			}
		}
		
		$kandidat = validasi($kandidat, $searchspacemin, $searchspacemax, $nvar);
		$kandidatscore = hitungfitness($kandidat, $nvar);
		
		if($kandidatscore < $agentscore[$i])
		{
			if($acak < $threshold1)
				$reward[$i][0] = $reward[$i][0] + 1;
			else
			{
				if($acak < $threshold2)
					$reward[$i][1] = $reward[$i][1] + 1;
				else
					$reward[$i][2] = $reward[$i][2] + 1;
			}
		}
		
		$agentpos[$i] = $kandidat;
		$agentscore[$i] = $kandidatscore;

		if($agentscore[$i] < $globalbest)
		{
			$agentbest = $agentpos[$i];
			$globalbest = $agentscore[$i];			
		}
	}	
	/*
	for($i=0;$i<$npopulasi;$i++)
	{
		if($agentscore[$i] < $globalbest)
		{
			$agentbest = $agentpos[$i];
			$globalbest = $agentscore[$i];			
		}
	}
	*/
	if($t == 1)
		$data1 = $globalbest;
	elseif($t == $maxiterasi/2)
		$data2 = $globalbest;
	elseif($t == $maxiterasi)
		$data3 = $globalbest;
}

echo "<br>$globalbest";
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "simulasi";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
$sql1 = "insert into tbl_data1 values ($fungsi, $data1, $data2, $data3)";
$conn -> query($sql1);

echo "<br>selesai";

function hitungfitness($arr, $nvar)
{
	$hasil = 0;
	for($i=0;$i<$nvar;$i++)
	{
		$hasil += pow($arr[$i], 2);
	}
	return $hasil;
}

function validasi($arr, $searchspacemin, $searchspacemax, $nvar)
{
	//validasi search space
	for($i=0;$i<$nvar;$i++)
	{
		if($arr[$i] < $searchspacemin[$i])
			$arr[$i] = $searchspacemin[$i];
		if($arr[$i] > $searchspacemax[$i])
			$arr[$i] = $searchspacemax[$i];
	}

	return $arr;
}

?>