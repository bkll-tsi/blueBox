-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: bluebox
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `bluebox`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `bluebox` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `bluebox`;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clientes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `nome` varchar(160) NOT NULL,
  `email` varchar(180) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `documento` varchar(14) DEFAULT NULL,
  `cidade` varchar(120) DEFAULT NULL,
  `uf` char(2) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `criado_por` bigint(20) unsigned NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `excluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clientes_documento` (`conta_id`,`documento`),
  KEY `idx_clientes_conta_nome` (`conta_id`,`nome`),
  KEY `idx_clientes_conta_email` (`conta_id`,`email`),
  KEY `idx_clientes_conta_cidade` (`conta_id`,`cidade`),
  KEY `fk_clientes_criador` (`criado_por`),
  CONSTRAINT `fk_clientes_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_clientes_criador` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_clientes_uf` CHECK (`uf` is null or char_length(`uf`) = 2)
) ENGINE=InnoDB AUTO_INCREMENT=9307 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES (1,1,'Construtora Vega','contato@vega.test','1133334444',NULL,'São Paulo','SP',NULL,1,'2026-11-09 00:14:50','2026-12-09 00:14:50',NULL),(2,1,'Studio Lume','oi@lume.test','1933334444',NULL,'Campinas','SP',NULL,1,'2026-11-11 00:14:50','2026-12-09 00:14:50',NULL),(3,1,'Padaria Bom Dia','bomdia@padaria.test','1333334444',NULL,'Santos','SP',NULL,2,'2026-11-14 00:14:50','2026-12-09 00:14:50',NULL),(4,1,'Clínica Sereno','contato@sereno.test','1133335555',NULL,'São Paulo','SP',NULL,1,'2026-11-17 00:14:50','2026-12-09 00:14:50',NULL),(5,1,'Escola Criativa','secretaria@criativa.test','1133336666',NULL,'Osasco','SP',NULL,2,'2026-11-19 00:14:50','2026-12-09 00:14:50',NULL),(6,1,'Restaurante Maré','reservas@mare.test','1333337777',NULL,'Guarujá','SP',NULL,1,'2026-11-21 00:14:50','2026-12-09 00:14:50',NULL),(7,2,'Oficina Bairro','contato@oficinabairro.test','3133334444',NULL,'Belo Horizonte','MG',NULL,4,'2026-11-19 00:14:50','2026-12-09 00:14:50',NULL),(8,2,'Moto Peças Silva','silva@motopecas.test','3133335555',NULL,'Contagem','MG',NULL,4,'2026-11-24 00:14:50','2026-12-09 00:14:50',NULL),(9,2,'Transportes Rota','rota@transportes.test','3133336666',NULL,'Belo Horizonte','MG',NULL,4,'2026-11-29 00:14:50','2026-12-09 00:14:50',NULL),(9001,9001,'Cliente KPI 01','kpi01@cliente.test','11981110001',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9002,9001,'Cliente KPI 02','kpi02@cliente.test','11981110002',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9003,9001,'Cliente KPI 03','kpi03@cliente.test','11981110003',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9004,9001,'Cliente KPI 04','kpi04@cliente.test','11981110004',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9005,9001,'Cliente KPI 05','kpi05@cliente.test','11981110005',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9006,9001,'Cliente KPI 06','kpi06@cliente.test','11981110006',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9007,9001,'Cliente KPI 07','kpi07@cliente.test','11981110007',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9008,9001,'Cliente KPI 08','kpi08@cliente.test','11981110008',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9009,9001,'Cliente KPI 09','kpi09@cliente.test','11981110009',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9010,9001,'Cliente KPI 10','kpi10@cliente.test','11981110010',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9011,9001,'Cliente KPI 11','kpi11@cliente.test','11981110011',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9012,9001,'Cliente KPI 12','kpi12@cliente.test','11981110012',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9013,9001,'Cliente KPI 13','kpi13@cliente.test','11981110013',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9014,9001,'Cliente KPI 14','kpi14@cliente.test','11981110014',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9015,9001,'Cliente KPI 15','kpi15@cliente.test','11981110015',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9016,9001,'Cliente KPI 16','kpi16@cliente.test','11981110016',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9017,9001,'Cliente KPI 17','kpi17@cliente.test','11981110017',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9018,9001,'Cliente KPI 18','kpi18@cliente.test','11981110018',NULL,'São Paulo','SP',NULL,9001,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9101,9002,'Cliente Atividade 01','ativ01@cliente.test','11982220001',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9102,9002,'Cliente Atividade 02','ativ02@cliente.test','11982220002',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9103,9002,'Cliente Atividade 03','ativ03@cliente.test','11982220003',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9104,9002,'Cliente Atividade 04','ativ04@cliente.test','11982220004',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9105,9002,'Cliente Atividade 05','ativ05@cliente.test','11982220005',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9106,9002,'Cliente Atividade 06','ativ06@cliente.test','11982220006',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9107,9002,'Cliente Atividade 07','ativ07@cliente.test','11982220007',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9108,9002,'Cliente Atividade 08','ativ08@cliente.test','11982220008',NULL,'Campinas','SP',NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9201,9003,'Cliente Inteligência 01','int01@cliente.test','11983330001',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9202,9003,'Cliente Inteligência 02','int02@cliente.test','11983330002',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9203,9003,'Cliente Inteligência 03','int03@cliente.test','11983330003',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9204,9003,'Cliente Inteligência 04','int04@cliente.test','11983330004',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9205,9003,'Cliente Inteligência 05','int05@cliente.test','11983330005',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9206,9003,'Cliente Inteligência 06','int06@cliente.test','11983330006',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9207,9003,'Cliente Inteligência 07','int07@cliente.test','11983330007',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9208,9003,'Cliente Inteligência 08','int08@cliente.test','11983330008',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9209,9003,'Cliente Inteligência 09','int09@cliente.test','11983330009',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9210,9003,'Cliente Inteligência 10','int10@cliente.test','11983330010',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9211,9003,'Cliente Inteligência 11','int11@cliente.test','11983330011',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9212,9003,'Cliente Inteligência 12','int12@cliente.test','11983330012',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9213,9003,'Cliente Inteligência 13','int13@cliente.test','11983330013',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9214,9003,'Cliente Inteligência 14','int14@cliente.test','11983330014',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9215,9003,'Cliente Inteligência 15','int15@cliente.test','11983330015',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9216,9003,'Cliente Inteligência 16','int16@cliente.test','11983330016',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9217,9003,'Cliente Inteligência 17','int17@cliente.test','11983330017',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9218,9003,'Cliente Inteligência 18','int18@cliente.test','11983330018',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9219,9003,'Cliente Inteligência 19','int19@cliente.test','11983330019',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9220,9003,'Cliente Inteligência 20','int20@cliente.test','11983330020',NULL,'Santos','SP',NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9301,9005,'Cliente Limite 01','lim01@cliente.test','11984440001',NULL,'Guarulhos','SP',NULL,9006,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9302,9005,'Cliente Limite 02','lim02@cliente.test','11984440002',NULL,'Guarulhos','SP',NULL,9006,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9303,9005,'Cliente Limite 03','lim03@cliente.test','11984440003',NULL,'Guarulhos','SP',NULL,9006,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9304,9005,'Cliente Limite 04','lim04@cliente.test','11984440004',NULL,'Guarulhos','SP',NULL,9006,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9305,9005,'Cliente Limite 05','lim05@cliente.test','11984440005',NULL,'Guarulhos','SP',NULL,9006,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9306,9005,'Cliente Limite 06','lim06@cliente.test','11984440006',NULL,'Guarulhos','SP',NULL,9006,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL);
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `confirmacao_email`
--

DROP TABLE IF EXISTS `confirmacao_email`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `confirmacao_email` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `codigo_hash` char(64) NOT NULL,
  `expira_em` datetime NOT NULL,
  `tentativas` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `usado_em` datetime DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_confirmacao_usuario` (`usuario_id`,`usado_em`,`expira_em`),
  CONSTRAINT `fk_confirmacao_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `confirmacao_email`
--

LOCK TABLES `confirmacao_email` WRITE;
/*!40000 ALTER TABLE `confirmacao_email` DISABLE KEYS */;
/*!40000 ALTER TABLE `confirmacao_email` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contas`
--

DROP TABLE IF EXISTS `contas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nome_empresa` varchar(160) NOT NULL,
  `cnpj` char(14) NOT NULL,
  `segmento` varchar(80) NOT NULL,
  `porte` enum('MEI','ME','EPP') NOT NULL,
  `ramo_atividade` enum('Comércio','Indústria','Prestação de Serviços') NOT NULL DEFAULT 'Prestação de Serviços',
  `cidade` varchar(120) NOT NULL,
  `uf` char(2) NOT NULL,
  `status_conta` enum('trial','ativo','bloqueado','excluido') NOT NULL DEFAULT 'trial',
  `plano_codigo` varchar(40) DEFAULT NULL,
  `trial_inicio` datetime DEFAULT NULL,
  `trial_fim` datetime DEFAULT NULL,
  `ativo_desde` datetime DEFAULT NULL,
  `exclusao_solicitada_em` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `excluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contas_cnpj` (`cnpj`),
  KEY `idx_contas_status` (`status_conta`,`trial_fim`),
  KEY `idx_contas_exclusao` (`status_conta`,`exclusao_solicitada_em`),
  CONSTRAINT `chk_contas_uf` CHECK (char_length(`uf`) = 2)
) ENGINE=InnoDB AUTO_INCREMENT=9007 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contas`
--

LOCK TABLES `contas` WRITE;
/*!40000 ALTER TABLE `contas` DISABLE KEYS */;
INSERT INTO `contas` VALUES (1,'Ateliê Aurora Design','11222333000181','Design e comunicação','ME','Prestação de Serviços','São Paulo','SP','trial',NULL,'2026-12-05 00:14:50','2026-12-19 00:14:50',NULL,NULL,'2026-12-05 00:14:50','2026-12-09 00:14:50',NULL),(2,'Oficina Norte','11444777000161','Manutenção automotiva','MEI','Prestação de Serviços','Belo Horizonte','MG','ativo','mei','2026-11-09 00:14:50','2026-11-23 00:14:50','2026-11-23 00:14:50',NULL,'2026-11-09 00:14:50','2026-12-09 00:14:50',NULL),(3,'Metalúrgica Horizonte','98765432000198','Metalurgia','EPP','Indústria','Joinville','SC','bloqueado',NULL,'2026-11-19 00:14:50','2026-12-03 00:14:50',NULL,NULL,'2026-11-19 00:14:50','2026-12-09 00:14:50',NULL),(9001,'Painel KPIs Teste','90000000000191','Tecnologia','ME','Prestação de Serviços','São Paulo','SP','ativo','me',NULL,NULL,'2026-12-09 00:14:50',NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9002,'Painel Atividades Teste','90000000000272','Consultoria','ME','Prestação de Serviços','Campinas','SP','ativo','me',NULL,NULL,'2026-12-09 00:14:50',NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9003,'Painel Inteligência Teste','90000000000353','Design','ME','Prestação de Serviços','Santos','SP','ativo','me',NULL,NULL,'2026-12-09 00:14:50',NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9004,'Painel Vazio Teste','90000000000434','Serviços','MEI','Prestação de Serviços','Osasco','SP','ativo','mei',NULL,NULL,'2026-12-09 00:14:50',NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9005,'Painel Limite Mês Teste','90000000000515','Serviços','ME','Prestação de Serviços','Guarulhos','SP','ativo','me',NULL,NULL,'2026-12-09 00:14:50',NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9006,'Painel Bloqueado Teste','90000000000606','Serviços','ME','Prestação de Serviços','São Paulo','SP','bloqueado',NULL,'2026-11-19 00:14:50','2026-12-04 00:14:50',NULL,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL);
/*!40000 ALTER TABLE `contas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `convites`
--

DROP TABLE IF EXISTS `convites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `convites` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `email` varchar(180) NOT NULL,
  `nome` varchar(160) DEFAULT NULL,
  `token_hash` char(64) NOT NULL,
  `status` enum('pendente','aceito','cancelado','expirado') NOT NULL DEFAULT 'pendente',
  `expira_em` datetime NOT NULL,
  `vaga_reservada` tinyint(1) NOT NULL DEFAULT 1,
  `criado_por` bigint(20) unsigned DEFAULT NULL,
  `aceito_em` datetime DEFAULT NULL,
  `cancelado_em` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_convites_token` (`token_hash`),
  KEY `idx_convites_pendentes` (`conta_id`,`status`,`expira_em`),
  KEY `idx_convites_email` (`conta_id`,`email`,`status`),
  KEY `fk_convites_criador` (`criado_por`),
  CONSTRAINT `fk_convites_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_convites_criador` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `convites`
--

LOCK TABLES `convites` WRITE;
/*!40000 ALTER TABLE `convites` DISABLE KEYS */;
INSERT INTO `convites` VALUES (1,2,'maria@oficina.test','Maria Prado','927882fcc28cd5d918e018e6eb0e858cf26fc82b352f370dae00d03b96a3c23c','pendente','2026-12-10 12:14:50',1,4,NULL,NULL,'2026-12-08 12:14:50','2026-12-09 00:14:50');
/*!40000 ALTER TABLE `convites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documentos`
--

DROP TABLE IF EXISTS `documentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documentos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `nome_original` varchar(255) NOT NULL,
  `nome_exibicao` varchar(255) DEFAULT NULL,
  `nome_armazenado` varchar(64) NOT NULL,
  `caminho` varchar(255) NOT NULL,
  `mime` varchar(120) NOT NULL,
  `extensao` varchar(8) NOT NULL,
  `tipo_documento` varchar(20) NOT NULL DEFAULT 'outro',
  `tipo_documento_nome` varchar(80) DEFAULT NULL,
  `link` varchar(2048) DEFAULT NULL,
  `tamanho` int(10) unsigned NOT NULL,
  `enviado_por` bigint(20) unsigned NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `excluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_documentos_arquivo` (`conta_id`,`nome_armazenado`),
  KEY `idx_documentos_negocio` (`negocio_id`,`excluido_em`),
  KEY `idx_documentos_conta_negocio` (`conta_id`,`negocio_id`,`excluido_em`),
  KEY `fk_documentos_usuario` (`enviado_por`),
  CONSTRAINT `fk_documentos_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_documentos_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_documentos_usuario` FOREIGN KEY (`enviado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documentos`
--

LOCK TABLES `documentos` WRITE;
/*!40000 ALTER TABLE `documentos` DISABLE KEYS */;
INSERT INTO `documentos` VALUES (1,1,6,'briefing-mare.pdf',NULL,'demo_doc_0001.pdf','uploads/1/6/demo_doc_0001.pdf','application/pdf','pdf','outro',NULL,NULL,24576,1,'2026-12-04 00:14:50',NULL),(2,1,9,'contrato-padaria.docx',NULL,'demo_doc_0002.docx','uploads/1/9/demo_doc_0002.docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document','docx','outro',NULL,NULL,18432,1,'2026-11-29 00:14:50',NULL);
/*!40000 ALTER TABLE `documentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `execucoes_servico`
--

DROP TABLE IF EXISTS `execucoes_servico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `execucoes_servico` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `servico_id` bigint(20) unsigned NOT NULL,
  `cliente_id` bigint(20) unsigned NOT NULL,
  `responsavel_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'planejado',
  `prazo` date DEFAULT NULL,
  `iniciado_em` datetime DEFAULT NULL,
  `concluido_em` datetime DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_execucoes_negocio` (`negocio_id`),
  KEY `idx_execucoes_conta_status` (`conta_id`,`status`,`prazo`),
  KEY `idx_execucoes_responsavel` (`conta_id`,`responsavel_id`),
  KEY `idx_execucoes_cliente` (`conta_id`,`cliente_id`),
  KEY `fk_execucoes_servico` (`servico_id`),
  KEY `fk_execucoes_cliente` (`cliente_id`),
  KEY `fk_execucoes_responsavel` (`responsavel_id`),
  CONSTRAINT `fk_execucoes_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_execucoes_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_execucoes_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_execucoes_responsavel` FOREIGN KEY (`responsavel_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_execucoes_servico` FOREIGN KEY (`servico_id`) REFERENCES `servicos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_execucoes_status` CHECK (`status` in ('planejado','em_execucao','pausado','concluido','cancelado'))
) ENGINE=InnoDB AUTO_INCREMENT=9013 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `execucoes_servico`
--

LOCK TABLES `execucoes_servico` WRITE;
/*!40000 ALTER TABLE `execucoes_servico` DISABLE KEYS */;
INSERT INTO `execucoes_servico` VALUES (1,2,11,5,7,4,'concluido','2026-12-08','2026-12-08 00:14:50','2026-12-08 00:14:50','Revisão concluída e veículo entregue.','2026-12-08 00:14:50'),(2,1,9,3,3,2,'em_execucao','2027-01-03','2026-12-07 00:14:50',NULL,'Calendário editorial aprovado; produção em andamento.','2026-12-07 00:14:50'),(9001,9001,9001,9001,9001,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9002,9001,9002,9001,9002,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9003,9001,9003,9001,9003,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9004,9001,9004,9001,9004,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9005,9001,9005,9001,9005,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9006,9001,9006,9001,9006,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9007,9001,9007,9001,9007,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9008,9001,9008,9001,9008,9001,'concluido','2026-12-08','2026-12-04 00:14:50','2026-12-09 12:00:00','Execução concluída.','2026-12-09 00:14:50'),(9009,9001,9009,9001,9009,9001,'em_execucao','2026-12-19','2026-12-07 00:14:50',NULL,'Em execução.','2026-12-09 00:14:50'),(9010,9001,9010,9001,9010,9001,'em_execucao','2026-12-19','2026-12-07 00:14:50',NULL,'Em execução.','2026-12-09 00:14:50'),(9011,9001,9019,9001,9001,9001,'em_execucao','2026-12-19','2026-12-08 00:14:50',NULL,'Em execução.','2026-12-09 00:14:50'),(9012,9001,9020,9001,9002,9001,'pausado','2026-12-19','2026-12-06 00:14:50',NULL,'Aguardando cliente.','2026-12-09 00:14:50');
/*!40000 ALTER TABLE `execucoes_servico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `interacoes`
--

DROP TABLE IF EXISTS `interacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `interacoes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `canal` enum('whatsapp') NOT NULL DEFAULT 'whatsapp',
  `resumo` text NOT NULL,
  `data_interacao` datetime NOT NULL,
  `criado_por` bigint(20) unsigned NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_interacoes_negocio` (`negocio_id`,`data_interacao`),
  KEY `idx_interacoes_conta_negocio` (`conta_id`,`negocio_id`,`data_interacao`),
  KEY `fk_interacoes_autor` (`criado_por`),
  CONSTRAINT `fk_interacoes_autor` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_interacoes_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_interacoes_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `interacoes`
--

LOCK TABLES `interacoes` WRITE;
/*!40000 ALTER TABLE `interacoes` DISABLE KEYS */;
INSERT INTO `interacoes` VALUES (1,1,1,'whatsapp','Cliente pediu portfólio e confirmou reunião.','2026-12-06 06:14:50',2,'2026-12-06 00:14:50'),(2,1,6,'whatsapp','Reunião inicial; cliente quer site e social.','2026-12-03 04:14:50',2,'2026-12-03 00:14:50'),(3,1,6,'whatsapp','Enviado orçamento revisado.','2026-12-07 00:14:50',1,'2026-12-07 00:14:50'),(4,1,9,'whatsapp','Aprovação do contrato pelo WhatsApp.','2026-12-06 00:14:50',2,'2026-12-06 00:14:50');
/*!40000 ALTER TABLE `interacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `motivos_perda`
--

DROP TABLE IF EXISTS `motivos_perda`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `motivos_perda` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `nome` varchar(40) NOT NULL,
  `criado_por` bigint(20) unsigned DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_motivos_perda_conta_nome` (`conta_id`,`nome`),
  KEY `idx_motivos_perda_conta` (`conta_id`,`criado_em`),
  KEY `fk_motivos_perda_criador` (`criado_por`),
  CONSTRAINT `fk_motivos_perda_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_motivos_perda_criador` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `motivos_perda`
--

LOCK TABLES `motivos_perda` WRITE;
/*!40000 ALTER TABLE `motivos_perda` DISABLE KEYS */;
/*!40000 ALTER TABLE `motivos_perda` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `negocio_comentarios`
--

DROP TABLE IF EXISTS `negocio_comentarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `negocio_comentarios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `conteudo` text NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_comentarios_negocio` (`negocio_id`,`criado_em`),
  KEY `idx_comentarios_conta_negocio` (`conta_id`,`negocio_id`,`criado_em`),
  KEY `idx_comentarios_usuario` (`usuario_id`),
  CONSTRAINT `fk_comentarios_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_comentarios_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comentarios_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `negocio_comentarios`
--

LOCK TABLES `negocio_comentarios` WRITE;
/*!40000 ALTER TABLE `negocio_comentarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `negocio_comentarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `negocio_historico`
--

DROP TABLE IF EXISTS `negocio_historico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `negocio_historico` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `conta_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `tipo` varchar(20) NOT NULL,
  `descricao` varchar(255) NOT NULL,
  `dados_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dados_json`)),
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_historico_negocio` (`negocio_id`,`tipo`,`criado_em`),
  KEY `idx_historico_conta` (`conta_id`,`criado_em`),
  KEY `fk_historico_usuario` (`usuario_id`),
  CONSTRAINT `fk_historico_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_historico_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historico_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `negocio_historico`
--

LOCK TABLES `negocio_historico` WRITE;
/*!40000 ALTER TABLE `negocio_historico` DISABLE KEYS */;
INSERT INTO `negocio_historico` VALUES (1,1,1,1,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-06 00:14:50'),(2,1,1,2,'interacao','Cliente pediu portfólio e confirmou reunião.',NULL,'2026-12-06 06:14:50'),(3,2,1,1,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-07 00:14:50'),(4,3,1,2,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-04 00:14:50'),(5,3,1,2,'interacao','Primeiro contato por WhatsApp.',NULL,'2026-12-04 03:14:50'),(6,4,1,1,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-02 00:14:50'),(7,4,1,1,'etapa','Etapa alterada de Prospecção para Envio de proposta.',NULL,'2026-12-08 00:14:50'),(8,5,1,3,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-01 00:14:50'),(9,5,1,3,'etapa','Etapa alterada para Reunião agendada.',NULL,'2026-12-05 00:14:50'),(10,6,1,1,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-03 00:14:50'),(11,6,1,2,'interacao','Reunião inicial; cliente quer site e social.',NULL,'2026-12-03 04:14:50'),(12,6,1,2,'etapa','Etapa alterada de Qualificação para Negociação.',NULL,'2026-12-06 00:14:50'),(13,6,1,1,'interacao','Enviado orçamento revisado.',NULL,'2026-12-07 00:14:50'),(14,7,1,1,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-05 00:14:50'),(15,8,1,1,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-09-30 00:14:50'),(16,8,1,1,'ganho','Negócio marcado como ganho.',NULL,'2026-10-15 00:14:50'),(17,9,1,2,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-11-27 00:14:50'),(18,9,1,1,'ganho','Negócio marcado como ganho.',NULL,'2026-12-07 00:14:50'),(19,10,1,1,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-11-19 00:14:50'),(20,10,1,1,'perda','Negócio marcado como perdido: Preço acima do orçamento.',NULL,'2026-12-01 00:14:50'),(21,11,2,4,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-04 00:14:50'),(22,11,2,4,'ganho','Negócio marcado como ganho.',NULL,'2026-12-08 00:14:50'),(23,12,2,4,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-12-07 00:14:50'),(24,13,2,4,'criacao','Negócio criado na etapa Prospecção.',NULL,'2026-11-14 00:14:50'),(25,13,2,4,'perda','Negócio marcado como perdido.',NULL,'2026-11-27 00:14:50'),(26,9201,9003,9004,'criacao','Negócio criado.',NULL,'2026-11-09 00:14:50'),(27,9201,9003,9004,'etapa','Etapa alterada.',NULL,'2026-11-19 00:14:50'),(28,9202,9003,9004,'criacao','Negócio criado.',NULL,'2026-11-09 00:14:50'),(29,9202,9003,9004,'interacao','Contato realizado.',NULL,'2026-12-04 00:14:50'),(30,9305,9005,9006,'interacao','Contato recente para manter o negócio ativo.',NULL,'2026-12-04 00:14:50');
/*!40000 ALTER TABLE `negocio_historico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `negocio_pessoas`
--

DROP TABLE IF EXISTS `negocio_pessoas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `negocio_pessoas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `nome` varchar(120) NOT NULL,
  `email` varchar(180) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `cargo` varchar(80) DEFAULT NULL,
  `principal` tinyint(1) NOT NULL DEFAULT 0,
  `criado_por` bigint(20) unsigned DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pessoas_negocio` (`negocio_id`),
  KEY `idx_pessoas_conta_negocio` (`conta_id`,`negocio_id`,`principal`),
  KEY `fk_pessoas_criador` (`criado_por`),
  CONSTRAINT `fk_pessoas_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pessoas_criador` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pessoas_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_pessoas_principal` CHECK (`principal` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `negocio_pessoas`
--

LOCK TABLES `negocio_pessoas` WRITE;
/*!40000 ALTER TABLE `negocio_pessoas` DISABLE KEYS */;
INSERT INTO `negocio_pessoas` VALUES (1,1,6,'Marina Costa','marina@mare.test','13987654321','Gerente',1,NULL,'2026-12-03 00:14:50'),(2,1,6,'Paulo Costa','paulo@mare.test','13987654322','Proprietário',0,NULL,'2026-12-03 00:14:50');
/*!40000 ALTER TABLE `negocio_pessoas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `negocios`
--

DROP TABLE IF EXISTS `negocios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `negocios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `titulo` varchar(160) NOT NULL,
  `cliente_id` bigint(20) unsigned NOT NULL,
  `responsavel_id` bigint(20) unsigned NOT NULL,
  `servico_id` bigint(20) unsigned DEFAULT NULL,
  `valor` decimal(12,2) DEFAULT NULL,
  `etapa` varchar(24) NOT NULL DEFAULT 'prospeccao',
  `origem` varchar(20) NOT NULL,
  `previsao_fechamento` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'aberto',
  `condicao_pagamento` varchar(160) DEFAULT NULL,
  `concorrente` varchar(160) DEFAULT NULL,
  `data_fechamento` datetime DEFAULT NULL,
  `fechado_por` bigint(20) unsigned DEFAULT NULL,
  `motivo_perda` varchar(255) DEFAULT NULL,
  `criado_por` bigint(20) unsigned NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `excluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_negocios_funil` (`conta_id`,`status`,`etapa`,`previsao_fechamento`),
  KEY `idx_negocios_previsao` (`conta_id`,`status`,`previsao_fechamento`),
  KEY `idx_negocios_responsavel` (`conta_id`,`responsavel_id`),
  KEY `idx_negocios_cliente` (`conta_id`,`cliente_id`),
  KEY `idx_negocios_excluido` (`conta_id`,`excluido_em`),
  KEY `fk_negocios_cliente` (`cliente_id`),
  KEY `fk_negocios_responsavel` (`responsavel_id`),
  KEY `fk_negocios_servico` (`servico_id`),
  KEY `fk_negocios_criador` (`criado_por`),
  KEY `idx_negocios_fechado_por` (`conta_id`,`fechado_por`),
  KEY `fk_negocios_fechado_por` (`fechado_por`),
  KEY `idx_negocios_relatorio_fechamento` (`conta_id`,`status`,`data_fechamento`),
  KEY `idx_negocios_relatorio_responsavel` (`conta_id`,`responsavel_id`,`status`),
  CONSTRAINT `fk_negocios_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_negocios_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_negocios_criador` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_negocios_fechado_por` FOREIGN KEY (`fechado_por`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_negocios_responsavel` FOREIGN KEY (`responsavel_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_negocios_servico` FOREIGN KEY (`servico_id`) REFERENCES `servicos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_negocios_etapa` CHECK (`etapa` in ('prospeccao','qualificacao','envio_proposta','reuniao_agendada','negociacao','fechamento')),
  CONSTRAINT `chk_negocios_origem` CHECK (`origem` in ('indicacao','instagram','whatsapp','site','outro')),
  CONSTRAINT `chk_negocios_status` CHECK (`status` in ('aberto','ganho','perdido')),
  CONSTRAINT `chk_negocios_valor` CHECK (`valor` is null or `valor` >= 0),
  CONSTRAINT `chk_negocios_ganho` CHECK (`status` <> 'ganho' or `etapa` = 'fechamento' and `valor` is not null and `data_fechamento` is not null and `fechado_por` is not null),
  CONSTRAINT `chk_negocios_perda` CHECK (`status` <> 'perdido' or `motivo_perda` is not null and char_length(`motivo_perda`) between 3 and 255 and `data_fechamento` is not null and `fechado_por` is not null)
) ENGINE=InnoDB AUTO_INCREMENT=9307 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `negocios`
--

LOCK TABLES `negocios` WRITE;
/*!40000 ALTER TABLE `negocios` DISABLE KEYS */;
INSERT INTO `negocios` VALUES (1,1,'Identidade visual — Construtora Vega',1,1,1,4500.00,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,1,'2026-12-06 00:14:50','2026-12-09 00:14:50',NULL),(2,1,'Site institucional — Studio Lume',2,2,2,8000.00,'prospeccao','instagram','2027-01-08','aberto',NULL,NULL,NULL,NULL,NULL,1,'2026-12-07 00:14:50','2026-12-09 00:14:50',NULL),(3,1,'Social media — Padaria Bom Dia',3,2,3,2500.00,'qualificacao','whatsapp','2027-01-03','aberto',NULL,NULL,NULL,NULL,NULL,2,'2026-12-04 00:14:50','2026-12-09 00:14:50',NULL),(4,1,'Consultoria — Clínica Sereno',4,1,4,6000.00,'envio_proposta','site','2026-12-27','aberto',NULL,NULL,NULL,NULL,NULL,1,'2026-12-02 00:14:50','2026-12-09 00:14:50',NULL),(5,1,'Rebranding — Escola Criativa',5,3,1,12000.00,'reuniao_agendada','indicacao','2026-12-21','aberto',NULL,NULL,NULL,NULL,NULL,3,'2026-12-01 00:14:50','2026-12-09 00:14:50',NULL),(6,1,'Site + social — Restaurante Maré',6,2,2,10500.00,'negociacao','instagram','2026-12-17','aberto','3x sem juros',NULL,NULL,NULL,NULL,1,'2026-12-03 00:14:50','2026-12-09 00:14:50',NULL),(7,1,'Identidade visual — Construtora Vega (fase 2)',1,1,1,3000.00,'fechamento','outro','2026-12-12','aberto',NULL,NULL,NULL,NULL,NULL,1,'2026-12-05 00:14:50','2026-12-09 00:14:50',NULL),(8,1,'Site institucional — Studio Lume (2025)',2,2,2,7800.00,'fechamento','site','2026-10-10','ganho','50% + 50%',NULL,'2026-10-15 00:14:50',1,NULL,1,'2026-09-30 00:14:50','2026-12-09 00:14:50',NULL),(9,1,'Social media — Padaria Bom Dia (mensal)',3,2,3,2500.00,'fechamento','whatsapp','2026-12-04','ganho','mensal',NULL,'2026-12-07 00:14:50',1,NULL,2,'2026-11-27 00:14:50','2026-12-09 00:14:50',NULL),(10,1,'Consultoria — Clínica Sereno',4,1,4,6000.00,'negociacao','site','2026-11-29','perdido',NULL,'Agência Norte','2026-12-01 00:14:50',1,'Preço acima do orçamento',1,'2026-11-19 00:14:50','2026-12-09 00:14:50',NULL),(11,2,'Revisão — Oficina Bairro',7,4,5,350.00,'fechamento','indicacao','2026-12-06','ganho','à vista',NULL,'2026-12-08 00:14:50',4,NULL,4,'2026-12-04 00:14:50','2026-12-09 00:14:50',NULL),(12,2,'Diagnóstico — Moto Peças Silva',8,4,6,180.00,'negociacao','whatsapp','2026-12-14','aberto',NULL,NULL,NULL,NULL,NULL,4,'2026-12-07 00:14:50','2026-12-09 00:14:50',NULL),(13,2,'Manutenção — Transportes Rota',9,4,5,700.00,'prospeccao','site','2026-11-24','perdido',NULL,NULL,'2026-11-27 00:14:50',4,'Cliente optou por oficina parceira',4,'2026-11-14 00:14:50','2026-12-09 00:14:50',NULL),(9001,9001,'Projeto ganho KPI 01',9001,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9002,9001,'Projeto ganho KPI 02',9002,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9003,9001,'Projeto ganho KPI 03',9003,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9004,9001,'Projeto ganho KPI 04',9004,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9005,9001,'Projeto ganho KPI 05',9005,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9006,9001,'Projeto ganho KPI 06',9006,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9007,9001,'Projeto ganho KPI 07',9007,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9008,9001,'Projeto ganho KPI 08',9008,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9009,9001,'Projeto ganho KPI 09',9009,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9010,9001,'Projeto ganho KPI 10',9010,9001,9001,5000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9001,NULL,9001,'2026-12-09 08:00:00','2026-12-09 00:14:50',NULL),(9011,9001,'Projeto perdido KPI 11',9011,9001,9001,2000.00,'negociacao','site','2026-12-09','perdido',NULL,NULL,'2026-12-09 11:00:00',9001,'Preço',9001,'2026-12-09 08:10:00','2026-12-09 00:14:50',NULL),(9012,9001,'Projeto perdido KPI 12',9012,9001,9001,2000.00,'negociacao','site','2026-12-09','perdido',NULL,NULL,'2026-12-09 11:00:00',9001,'Preço',9001,'2026-12-09 08:10:00','2026-12-09 00:14:50',NULL),(9013,9001,'Projeto perdido KPI 13',9013,9001,9001,2000.00,'negociacao','site','2026-12-09','perdido',NULL,NULL,'2026-12-09 11:00:00',9001,'Preço',9001,'2026-12-09 08:10:00','2026-12-09 00:14:50',NULL),(9014,9001,'Projeto perdido KPI 14',9014,9001,9001,2000.00,'negociacao','site','2026-12-09','perdido',NULL,NULL,'2026-12-09 11:00:00',9001,'Prazo',9001,'2026-12-09 08:10:00','2026-12-09 00:14:50',NULL),(9015,9001,'Projeto perdido KPI 15',9015,9001,9001,2000.00,'negociacao','site','2026-12-09','perdido',NULL,NULL,'2026-12-09 11:00:00',9001,'Prazo',9001,'2026-12-09 08:10:00','2026-12-09 00:14:50',NULL),(9016,9001,'Previsão KPI — Negociação',9016,9001,9001,10000.00,'negociacao','indicacao','2026-12-31','aberto',NULL,NULL,NULL,NULL,NULL,9001,'2026-12-09 08:20:00','2026-12-09 00:14:50',NULL),(9017,9001,'Previsão KPI — Envio de proposta',9017,9001,9001,5000.00,'envio_proposta','indicacao','2026-12-31','aberto',NULL,NULL,NULL,NULL,NULL,9001,'2026-12-09 08:20:00','2026-12-09 00:14:50',NULL),(9018,9001,'Previsão KPI — Prospecção',9018,9001,9001,2000.00,'prospeccao','indicacao','2026-12-31','aberto',NULL,NULL,NULL,NULL,NULL,9001,'2026-12-09 08:20:00','2026-12-09 00:14:50',NULL),(9019,9001,'Execução ativa — projeto anterior 01',9001,9001,9001,1000.00,'fechamento','indicacao','2026-11-30','ganho','À vista',NULL,'2026-11-30 10:00:00',9001,NULL,9001,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9020,9001,'Execução ativa — projeto anterior 02',9002,9001,9001,1000.00,'fechamento','indicacao','2026-11-30','ganho','À vista',NULL,'2026-11-30 10:00:00',9001,NULL,9001,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9101,9002,'Negócio para tarefa A',9101,9003,NULL,NULL,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9102,9002,'Negócio para tarefa B',9102,9003,NULL,NULL,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9103,9002,'Negócio para tarefa C',9103,9003,NULL,NULL,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9104,9002,'Negócio para tarefa D',9104,9003,NULL,NULL,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9105,9002,'Negócio para tarefa E',9105,9003,NULL,NULL,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9106,9002,'Negócio com previsão hoje',9106,9003,NULL,NULL,'negociacao','indicacao','2026-12-09','aberto',NULL,NULL,NULL,NULL,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9107,9002,'Negócio com previsão amanhã',9107,9003,NULL,NULL,'negociacao','indicacao','2026-12-10','aberto',NULL,NULL,NULL,NULL,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9108,9002,'Negócio ganho com previsão hoje',9108,9003,NULL,1000.00,'fechamento','indicacao','2026-12-09','ganho','À vista',NULL,'2026-12-09 10:00:00',9003,NULL,9003,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9201,9003,'Parado A — último evento há 20 dias',9201,9004,NULL,NULL,'negociacao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9004,'2026-11-09 00:14:50','2026-12-09 00:14:50',NULL),(9202,9003,'Ativo B — último evento há 5 dias',9202,9004,NULL,NULL,'negociacao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9004,'2026-11-09 00:14:50','2026-12-09 00:14:50',NULL),(9203,9003,'Parado C — criado há 16 dias sem evento',9203,9004,NULL,NULL,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9004,'2026-11-23 00:14:50','2026-12-09 00:14:50',NULL),(9204,9003,'Ativo D — criado há 10 dias sem evento',9204,9004,NULL,NULL,'prospeccao','indicacao','2026-12-29','aberto',NULL,NULL,NULL,NULL,NULL,9004,'2026-11-29 00:14:50','2026-12-09 00:14:50',NULL),(9205,9003,'Fechamento E — amanhã',9205,9004,NULL,NULL,'negociacao','indicacao','2026-12-10','aberto',NULL,NULL,NULL,NULL,NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9206,9003,'Fechamento F — daqui a 8 dias',9206,9004,NULL,NULL,'negociacao','indicacao','2026-12-17','aberto',NULL,NULL,NULL,NULL,NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9207,9003,'Fechamento G — daqui a 7 dias',9207,9004,NULL,NULL,'negociacao','indicacao','2026-12-16','aberto',NULL,NULL,NULL,NULL,NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9208,9003,'Ganho H — previsão em 2 dias',9208,9004,NULL,1000.00,'fechamento','indicacao','2026-12-11','ganho','À vista',NULL,'2026-12-09 10:00:00',9004,NULL,9004,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9209,9003,'Perdido Preço 01',9209,9004,NULL,1000.00,'negociacao','indicacao','2026-12-04','perdido',NULL,NULL,'2026-12-09 10:00:00',9004,'Preço',9004,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9210,9003,'Perdido Preço 02',9210,9004,NULL,1000.00,'negociacao','indicacao','2026-12-04','perdido',NULL,NULL,'2026-12-09 10:00:00',9004,'Preço',9004,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9211,9003,'Perdido Preço 03',9211,9004,NULL,1000.00,'negociacao','indicacao','2026-12-04','perdido',NULL,NULL,'2026-12-09 10:00:00',9004,'Preço',9004,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9212,9003,'Perdido Preço 04',9212,9004,NULL,1000.00,'negociacao','indicacao','2026-10-30','perdido',NULL,NULL,'2026-11-30 10:00:00',9004,'Preço',9004,'2026-10-20 00:14:50','2026-12-09 00:14:50',NULL),(9213,9003,'Perdido Preço 05',9213,9004,NULL,1000.00,'negociacao','indicacao','2026-10-30','perdido',NULL,NULL,'2026-11-30 10:00:00',9004,'Preço',9004,'2026-10-20 00:14:50','2026-12-09 00:14:50',NULL),(9214,9003,'Perdido Prazo 01',9214,9004,NULL,1000.00,'negociacao','indicacao','2026-12-04','perdido',NULL,NULL,'2026-12-09 10:00:00',9004,'Prazo',9004,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9215,9003,'Perdido Prazo 02',9215,9004,NULL,1000.00,'negociacao','indicacao','2026-12-04','perdido',NULL,NULL,'2026-12-09 10:00:00',9004,'Prazo',9004,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9216,9003,'Perdido Prazo 03',9216,9004,NULL,1000.00,'negociacao','indicacao','2026-10-30','perdido',NULL,NULL,'2026-11-30 10:00:00',9004,'Prazo',9004,'2026-10-20 00:14:50','2026-12-09 00:14:50',NULL),(9217,9003,'Perdido Concorrente 01',9217,9004,NULL,1000.00,'negociacao','indicacao','2026-10-30','perdido',NULL,NULL,'2026-11-30 10:00:00',9004,'Concorrente',9004,'2026-10-20 00:14:50','2026-12-09 00:14:50',NULL),(9218,9003,'Perdido Concorrente 02',9218,9004,NULL,1000.00,'negociacao','indicacao','2026-10-30','perdido',NULL,NULL,'2026-11-30 10:00:00',9004,'Concorrente',9004,'2026-10-20 00:14:50','2026-12-09 00:14:50',NULL),(9219,9003,'Perdido Cliente sumiu 01',9219,9004,NULL,1000.00,'negociacao','indicacao','2026-10-30','perdido',NULL,NULL,'2026-11-30 10:00:00',9004,'Cliente sumiu',9004,'2026-10-20 00:14:50','2026-12-09 00:14:50',NULL),(9220,9003,'Perdido Preço antigo — 91 dias',9220,9004,NULL,1000.00,'negociacao','indicacao','2026-09-09','perdido',NULL,NULL,'2026-09-09 00:14:50',9004,'Preço',9004,'2026-08-21 00:14:50','2026-12-09 00:14:50',NULL),(9301,9005,'Ganho último dia do mês anterior 23:59:59',9301,9006,NULL,9000.00,'fechamento','indicacao','2026-11-30','ganho','À vista',NULL,'2026-11-30 23:59:59',9006,NULL,9006,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9302,9005,'Ganho primeiro dia do mês seguinte 00:00:00',9302,9006,NULL,8000.00,'fechamento','indicacao','2027-01-01','ganho','À vista',NULL,'2027-01-01 00:00:00',9006,NULL,9006,'2027-01-01 00:00:00','2026-12-09 00:14:50',NULL),(9303,9005,'Ganho primeiro dia do mês corrente 00:00:00',9303,9006,NULL,1000.00,'fechamento','indicacao','2026-12-01','ganho','À vista',NULL,'2026-12-01 00:00:00',9006,NULL,9006,'2026-12-01 00:00:00','2026-12-09 00:14:50',NULL),(9304,9005,'Aberto com previsão no último dia do mês',9304,9006,NULL,1000.00,'negociacao','indicacao','2026-12-31','aberto',NULL,NULL,NULL,NULL,NULL,9006,'2026-12-01 00:00:00','2026-12-09 00:14:50',NULL),(9305,9005,'Aberto com previsão no mês anterior',9305,9006,NULL,5000.00,'negociacao','indicacao','2026-11-30','aberto',NULL,NULL,NULL,NULL,NULL,9006,'2026-10-30 00:14:50','2026-12-09 00:14:50',NULL),(9306,9005,'Perdido há 100 dias',9306,9006,NULL,1000.00,'negociacao','indicacao','2026-08-31','perdido',NULL,NULL,'2026-08-31 00:14:50',9006,'Preço',9006,'2026-08-11 00:14:50','2026-12-09 00:14:50',NULL);
/*!40000 ALTER TABLE `negocios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificacoes`
--

DROP TABLE IF EXISTS `notificacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notificacoes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `comentario_id` bigint(20) unsigned DEFAULT NULL,
  `tipo` varchar(40) NOT NULL DEFAULT 'mencao',
  `titulo` varchar(160) NOT NULL,
  `mensagem` varchar(500) NOT NULL,
  `url` varchar(500) NOT NULL,
  `lida_em` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_notificacoes_usuario_comentario` (`usuario_id`,`comentario_id`),
  KEY `idx_notificacoes_usuario` (`conta_id`,`usuario_id`,`lida_em`,`criado_em`),
  KEY `idx_notificacoes_negocio` (`negocio_id`),
  KEY `fk_notificacoes_comentario` (`comentario_id`),
  CONSTRAINT `fk_notificacoes_comentario` FOREIGN KEY (`comentario_id`) REFERENCES `negocio_comentarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notificacoes_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notificacoes_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notificacoes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificacoes`
--

LOCK TABLES `notificacoes` WRITE;
/*!40000 ALTER TABLE `notificacoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `notificacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `porte_historico`
--

DROP TABLE IF EXISTS `porte_historico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `porte_historico` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `porte_anterior` enum('MEI','ME','EPP') NOT NULL,
  `porte_novo` enum('MEI','ME','EPP') NOT NULL,
  `ramo_anterior` enum('Comércio','Indústria','Prestação de Serviços') NOT NULL,
  `ramo_novo` enum('Comércio','Indústria','Prestação de Serviços') NOT NULL,
  `usuarios_ativos` int(10) unsigned NOT NULL DEFAULT 0,
  `convites_pendentes` int(10) unsigned NOT NULL DEFAULT 0,
  `dados_revalidados_em` datetime NOT NULL,
  `alterado_por` bigint(20) unsigned DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_porte_historico_conta` (`conta_id`,`dados_revalidados_em`),
  KEY `fk_porte_historico_autor` (`alterado_por`),
  CONSTRAINT `fk_porte_historico_autor` FOREIGN KEY (`alterado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_porte_historico_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `porte_historico`
--

LOCK TABLES `porte_historico` WRITE;
/*!40000 ALTER TABLE `porte_historico` DISABLE KEYS */;
INSERT INTO `porte_historico` VALUES (1,1,'MEI','ME','Prestação de Serviços','Prestação de Serviços',2,0,'2026-11-19 00:14:50',1,'2026-11-19 00:14:50');
/*!40000 ALTER TABLE `porte_historico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `propostas`
--

DROP TABLE IF EXISTS `propostas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `propostas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `descricao` text NOT NULL,
  `condicao_pagamento` varchar(160) DEFAULT NULL,
  `valor` decimal(12,2) DEFAULT NULL,
  `itens_json` text DEFAULT NULL,
  `desconto_percentual` decimal(5,2) NOT NULL DEFAULT 0.00,
  `custo_estimado` decimal(12,2) DEFAULT NULL,
  `aprovacao_status` enum('pendente','aprovada','recusada') DEFAULT NULL,
  `aprovacao_solicitada_por` bigint(20) unsigned DEFAULT NULL,
  `aprovacao_solicitada_em` datetime DEFAULT NULL,
  `aprovacao_decidida_por` bigint(20) unsigned DEFAULT NULL,
  `aprovacao_decidida_em` datetime DEFAULT NULL,
  `aprovacao_motivo` varchar(500) DEFAULT NULL,
  `criado_por` bigint(20) unsigned NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `excluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_propostas_negocio` (`negocio_id`,`criado_em`),
  KEY `idx_propostas_conta_negocio` (`conta_id`,`negocio_id`,`excluido_em`),
  KEY `idx_propostas_aprovacao` (`conta_id`,`aprovacao_status`,`aprovacao_solicitada_em`),
  KEY `fk_propostas_usuario` (`criado_por`),
  CONSTRAINT `fk_propostas_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_propostas_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_propostas_usuario` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `propostas`
--

LOCK TABLES `propostas` WRITE;
/*!40000 ALTER TABLE `propostas` DISABLE KEYS */;
INSERT INTO `propostas` VALUES (1,1,4,'Diagnóstico de marca, oficinas e plano de posicionamento.','50% na aprovação; 50% na entrega',6000.00,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-03 00:14:50','2026-12-09 00:14:50',NULL),(2,1,6,'Site institucional e gestão de social media por 6 meses.','3x sem juros',10500.00,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-04 00:14:50','2026-12-09 00:14:50',NULL);
/*!40000 ALTER TABLE `propostas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rate_limits`
--

DROP TABLE IF EXISTS `rate_limits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rate_limits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `chave` varchar(160) NOT NULL,
  `janela_inicio` datetime NOT NULL,
  `contador` int(10) unsigned NOT NULL DEFAULT 1,
  `bloqueado_ate` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rate_chave_janela` (`chave`,`janela_inicio`),
  KEY `idx_rate_limpeza` (`janela_inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rate_limits`
--

LOCK TABLES `rate_limits` WRITE;
/*!40000 ALTER TABLE `rate_limits` DISABLE KEYS */;
/*!40000 ALTER TABLE `rate_limits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recuperacao_senha`
--

DROP TABLE IF EXISTS `recuperacao_senha`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recuperacao_senha` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `codigo_hash` char(64) NOT NULL,
  `expira_em` datetime NOT NULL,
  `tentativas` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `usado_em` datetime DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_recuperacao_usuario` (`usuario_id`,`usado_em`,`expira_em`),
  CONSTRAINT `fk_recuperacao_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recuperacao_senha`
--

LOCK TABLES `recuperacao_senha` WRITE;
/*!40000 ALTER TABLE `recuperacao_senha` DISABLE KEYS */;
/*!40000 ALTER TABLE `recuperacao_senha` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `remember_tokens`
--

DROP TABLE IF EXISTS `remember_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `remember_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `selector` char(24) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `session_version` int(10) unsigned NOT NULL,
  `expira_em` datetime NOT NULL,
  `ultimo_uso_em` datetime DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_remember_selector` (`selector`),
  KEY `idx_remember_usuario` (`usuario_id`,`expira_em`),
  KEY `idx_remember_expira` (`expira_em`),
  CONSTRAINT `fk_remember_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `remember_tokens`
--

LOCK TABLES `remember_tokens` WRITE;
/*!40000 ALTER TABLE `remember_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `remember_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schema_migrations`
--

DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schema_migrations` (
  `nome` varchar(255) NOT NULL,
  `aplicada_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schema_migrations`
--

LOCK TABLES `schema_migrations` WRITE;
/*!40000 ALTER TABLE `schema_migrations` DISABLE KEYS */;
INSERT INTO `schema_migrations` VALUES ('task-05-convites.sql','2026-12-09 00:14:49'),('task-07-porte-historico.sql','2026-12-09 00:14:49'),('task-09-clientes.sql','2026-12-09 00:14:49'),('task-10-servicos.sql','2026-12-09 00:14:49'),('task-11-funil.sql','2026-12-09 00:14:49'),('task-12-comentarios-negocio.sql','2026-12-09 00:14:49'),('task-13-tarefas.sql','2026-12-09 00:14:49'),('task-14-idx-documentos.sql','2026-12-09 00:14:49'),('task-15-propostas.sql','2026-12-09 00:14:49'),('task-16-interacoes.sql','2026-12-09 00:14:49'),('task-17-pessoas-criado-por.sql','2026-12-09 00:14:49'),('task-18-ganho-perda-execucao.sql','2026-12-09 00:14:49'),('task-18-motivos-perda.sql','2026-12-09 00:14:49'),('task-21-relatorios.sql','2026-12-09 00:14:50'),('task-25-remember-me.sql','2026-12-09 00:14:50'),('task-26-ramo-atividade-tres-opcoes.sql','2026-12-09 00:14:50'),('task-27-notificacoes.sql','2026-12-09 00:14:50'),('task-28-notificacoes-url-funil.sql','2026-12-09 00:14:50');
/*!40000 ALTER TABLE `schema_migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `servicos`
--

DROP TABLE IF EXISTS `servicos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `servicos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `nome` varchar(120) NOT NULL,
  `descricao` text DEFAULT NULL,
  `valor_referencia` decimal(12,2) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `excluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_servicos_conta` (`conta_id`,`ativo`,`nome`),
  KEY `idx_servicos_conta_excluido` (`conta_id`,`excluido_em`),
  CONSTRAINT `fk_servicos_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_servicos_valor` CHECK (`valor_referencia` is null or `valor_referencia` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=9005 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `servicos`
--

LOCK TABLES `servicos` WRITE;
/*!40000 ALTER TABLE `servicos` DISABLE KEYS */;
INSERT INTO `servicos` VALUES (1,1,'Identidade visual','Logo, paleta, tipografia e manual básico.',4500.00,1,'2026-11-09 00:14:50','2026-12-09 00:14:50',NULL),(2,1,'Site institucional','Site responsivo de até 6 páginas.',8000.00,1,'2026-11-09 00:14:50','2026-12-09 00:14:50',NULL),(3,1,'Gestão de redes sociais','Planejamento e 12 posts por mês.',2500.00,1,'2026-11-11 00:14:50','2026-12-09 00:14:50',NULL),(4,1,'Consultoria de marca','Diagnóstico e plano de posicionamento.',6000.00,1,'2026-11-13 00:14:50','2026-12-09 00:14:50',NULL),(5,2,'Manutenção preventiva','Revisão completa com troca de óleo.',350.00,1,'2026-11-19 00:14:50','2026-12-09 00:14:50',NULL),(6,2,'Diagnóstico elétrico','Verificação de bateria, alternador e partida.',180.00,1,'2026-11-21 00:14:50','2026-12-09 00:14:50',NULL),(9001,9001,'Identidade visual','Logo, paleta e manual básico.',5000.00,1,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9002,9001,'Site institucional','Site responsivo.',8000.00,1,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9003,9001,'Gestão de redes sociais','Planejamento e posts.',2500.00,1,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9004,9001,'Consultoria de marca','Diagnóstico de posicionamento.',6000.00,1,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL);
/*!40000 ALTER TABLE `servicos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tarefas`
--

DROP TABLE IF EXISTS `tarefas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tarefas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `negocio_id` bigint(20) unsigned NOT NULL,
  `titulo` varchar(160) NOT NULL,
  `descricao` text DEFAULT NULL,
  `prazo` datetime DEFAULT NULL,
  `status` enum('pendente','concluida','cancelada') NOT NULL DEFAULT 'pendente',
  `responsavel_id` bigint(20) unsigned NOT NULL,
  `criado_por` bigint(20) unsigned NOT NULL,
  `concluido_em` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tarefas_agenda` (`conta_id`,`responsavel_id`,`status`,`prazo`),
  KEY `idx_tarefas_negocio` (`negocio_id`,`status`,`prazo`),
  KEY `fk_tarefas_responsavel` (`responsavel_id`),
  KEY `fk_tarefas_criador` (`criado_por`),
  CONSTRAINT `fk_tarefas_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tarefas_criador` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tarefas_negocio` FOREIGN KEY (`negocio_id`) REFERENCES `negocios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tarefas_responsavel` FOREIGN KEY (`responsavel_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tarefas`
--

LOCK TABLES `tarefas` WRITE;
/*!40000 ALTER TABLE `tarefas` DISABLE KEYS */;
INSERT INTO `tarefas` VALUES (1,1,1,'Ligar para a Construtora Vega','Confirmar interesse e agendar visita.','2026-12-09 10:00:00','pendente',2,1,NULL,'2026-12-07 00:14:50','2026-12-09 00:14:50'),(2,1,3,'Enviar proposta comercial','Incluir pacote de 12 posts.','2026-12-11 00:14:50','pendente',2,1,NULL,'2026-12-08 00:14:50','2026-12-09 00:14:50'),(3,1,6,'Reunião de negociação','Apresentar orçamento revisado.','2026-12-09 15:00:00','pendente',1,2,NULL,'2026-12-08 00:14:50','2026-12-09 00:14:50'),(4,1,9,'Follow-up pós-fechamento','Enviar pesquisa de satisfação.','2026-12-08 00:14:50','concluida',2,1,'2026-12-08 00:14:50','2026-12-06 00:14:50','2026-12-09 00:14:50'),(9101,9002,9101,'Tarefa A — hoje 00:00','Deve aparecer como atrasada.','2026-12-09 00:00:00','pendente',9003,9003,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50'),(9102,9002,9102,'Tarefa B — hoje 23:59','Deve aparecer sem badge de atraso.','2026-12-09 23:59:59','pendente',9003,9003,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50'),(9103,9002,9103,'Tarefa C — ontem','Não deve aparecer.','2026-12-08 10:00:00','pendente',9003,9003,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50'),(9104,9002,9104,'Tarefa D — amanhã','Não deve aparecer.','2026-12-10 10:00:00','pendente',9003,9003,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50'),(9105,9002,9105,'Tarefa E — concluída hoje','Não deve aparecer.','2026-12-09 12:00:00','concluida',9003,9003,'2026-12-09 12:30:00','2026-12-09 00:14:50','2026-12-09 00:14:50');
/*!40000 ALTER TABLE `tarefas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` bigint(20) unsigned NOT NULL,
  `nome` varchar(80) NOT NULL,
  `sobrenome` varchar(80) NOT NULL,
  `email` varchar(180) NOT NULL,
  `whatsapp` varchar(20) NOT NULL,
  `senha_hash` varchar(255) NOT NULL,
  `papel` enum('administrador','colaborador') NOT NULL DEFAULT 'colaborador',
  `status` enum('pendente','ativo','inativo') NOT NULL DEFAULT 'pendente',
  `pode_editar_negocio` tinyint(1) NOT NULL DEFAULT 0,
  `pode_excluir_negocio` tinyint(1) NOT NULL DEFAULT 0,
  `pode_fechar_negocio` tinyint(1) NOT NULL DEFAULT 0,
  `email_confirmado_em` datetime DEFAULT NULL,
  `session_version` int(10) unsigned NOT NULL DEFAULT 1,
  `ultimo_acesso_em` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `excluido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  KEY `idx_usuarios_conta` (`conta_id`,`papel`,`status`),
  CONSTRAINT `fk_usuarios_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9008 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,1,'Rafael','Almeida','rafael@aurora.test','11987654321','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-12-05 00:14:50',1,NULL,'2026-12-05 00:14:50','2026-12-09 00:14:50',NULL),(2,1,'Ana','Souza','ana@aurora.test','11987654322','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','colaborador','ativo',0,0,0,'2026-12-05 00:14:50',1,NULL,'2026-12-05 00:14:50','2026-12-09 00:14:50',NULL),(3,1,'Bruno','Lima','bruno@aurora.test','11987654323','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','colaborador','ativo',1,1,1,'2026-12-05 00:14:50',1,NULL,'2026-12-05 00:14:50','2026-12-09 00:14:50',NULL),(4,2,'Carla','Mendes','carla@oficina.test','31987654321','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-11-09 00:14:50',1,NULL,'2026-11-09 00:14:50','2026-12-09 00:14:50',NULL),(5,3,'Diego','Rocha','diego@metalhorizonte.test','47987654321','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-11-19 00:14:50',1,NULL,'2026-11-19 00:14:50','2026-12-09 00:14:50',NULL),(9001,9001,'Admin','KPIs','painel.kpi.admin@bluebox.test','11990000001','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-12-09 00:14:50',1,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9002,9001,'Colaborador','KPIs','painel.kpi.colab@bluebox.test','11990000002','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','colaborador','ativo',0,0,0,'2026-12-09 00:14:50',1,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9003,9002,'Admin','Atividades','painel.atividades.admin@bluebox.test','11990000003','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-12-09 00:14:50',1,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9004,9003,'Admin','Inteligência','painel.inteligencia.admin@bluebox.test','11990000004','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-12-09 00:14:50',1,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9005,9004,'Admin','Vazio','painel.vazio.admin@bluebox.test','11990000005','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-12-09 00:14:50',1,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9006,9005,'Admin','Limite','painel.limite.admin@bluebox.test','11990000006','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-12-09 00:14:50',1,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL),(9007,9006,'Admin','Bloqueado','painel.bloqueado.admin@bluebox.test','11990000007','$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..','administrador','ativo',0,0,0,'2026-12-09 00:14:50',1,NULL,'2026-12-09 00:14:50','2026-12-09 00:14:50',NULL);
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'bluebox'
--

--
-- Dumping routines for database 'bluebox'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-09 21:08:04
