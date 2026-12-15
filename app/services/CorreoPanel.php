<?php
declare(strict_types=1);

/** Consultas de lectura: estado actual separado de ejecuciones históricas. */
final class CorreoPanel
{
    public function __construct(private PDO $pdo) {}

    public function recordatoriosHoy(?int $edicion=null): array
    {
        $sql="SELECT c.id,c.edicion_id,c.fecha_inicio,a.titulo,i.id AS inscripcion,p.nombre,p.apellido,p.email,i.inscripto_en,
        ct.estado,ct.enviado_en,ct.id AS comunicacion,
        (ct.id IS NULL AND i.inscripto_en>TIMESTAMP(CURDATE(),'07:30:00')) AS tardia,
        (SELECT ci.resultado FROM correo_intentos ci WHERE ci.comunicacion_id=ct.id ORDER BY ci.id DESC LIMIT 1) AS resultado,
        EXISTS(SELECT 1 FROM correo_intentos ci WHERE ci.comunicacion_id=ct.id AND ci.resultado='enviado' AND ci.origen IN ('manual','recuperacion')) AS recuperado
        FROM clases c JOIN ediciones e ON e.id=c.edicion_id JOIN actividades a ON a.id=e.actividad_id
        JOIN inscripciones i ON i.edicion_id=e.id AND i.estado='confirmada' JOIN personas p ON p.id=i.persona_id
        LEFT JOIN comunicaciones_transaccionales ct ON ct.id=(SELECT MAX(x.id) FROM comunicaciones_transaccionales x WHERE x.inscripcion_id=i.id AND x.clase_id=c.id AND x.tipo='recordatorio_clase')
        WHERE DATE(c.fecha_inicio)=CURDATE() AND e.estado NOT IN ('borrador','cancelada')";
        $params=[];
        if($edicion){$sql.=' AND e.id=?';$params[]=$edicion;}
        $sql.=' ORDER BY c.fecha_inicio,c.id,p.apellido,p.nombre';
        $q=$this->pdo->prepare($sql);$q->execute($params);
        return self::agrupar($q->fetchAll());
    }

    public static function agrupar(array $rows):array
    {
        $grupos=[];
        foreach($rows as $row){
            $id=$row['id'];
            $grupos[$id]??=array_intersect_key($row,array_flip(['id','edicion_id','fecha_inicio','titulo']))+
                ['destinatarios'=>0,'aceptados'=>0,'errores'=>0,'revision'=>0,'pendientes'=>0,'tardias'=>0,'recuperados'=>0,'ultimo_aceptado'=>null,'detalle'=>[]];
            $grupo=&$grupos[$id];
            $tipo=match(true){
                (bool)$row['tardia']=>'tardias',
                $row['estado']==='enviado'=>'aceptados',
                $row['estado']==='error'=>'errores',
                $row['resultado']==='incierto'=>'revision',
                default=>'pendientes'
            };
            $grupo[$tipo]++;
            if($tipo!=='tardias')$grupo['destinatarios']++;
            if($tipo==='aceptados'){
                $grupo['ultimo_aceptado']=max($grupo['ultimo_aceptado'],$row['enviado_en']);
                $grupo['recuperados']+=(int)$row['recuperado'];
            }
            $grupo['detalle'][$tipo][]=$row;
            unset($grupo);
        }
        return array_values($grupos);
    }

    public function contexto(array $inscripciones): array
    {
        if(!$inscripciones)return [];
        $ids=array_values(array_unique(array_map('intval',$inscripciones)));
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $q=$this->pdo->prepare("SELECT i.id,i.estado,MAX(ct.enviado_en) AS recordatorio_aceptado
        FROM inscripciones i LEFT JOIN comunicaciones_transaccionales ct ON ct.inscripcion_id=i.id AND ct.tipo='recordatorio_clase' AND ct.estado='enviado'
        AND EXISTS(SELECT 1 FROM clases c WHERE c.id=ct.clase_id AND DATE(c.fecha_inicio)=CURDATE())
        WHERE i.id IN ($marks) GROUP BY i.id,i.estado");
        $q->execute($ids);return array_column($q->fetchAll(),null,'id');
    }
}
