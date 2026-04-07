-- --------------------------------------------------------
-- Servidor:                     127.0.0.1
-- Versão do servidor:           8.4.3 - MySQL Community Server - GPL
-- OS do Servidor:               Win64
-- HeidiSQL Versão:              12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Copiando dados para a tabela hotel_system.configuracoes: ~5 rows (aproximadamente)
INSERT IGNORE INTO `configuracoes` (`id`, `chave`, `valor`, `atualizado_em`) VALUES
	(1, 'hotel_nome', 'Belle Vue Hotel', '2026-03-30 21:53:07'),
	(2, 'hotel_endereco', 'Rua das Flores, 100 — Centro', '2026-03-30 21:53:07'),
	(3, 'hotel_telefone', '(63) 99999-0000', '2026-03-30 21:53:07'),
	(4, 'hotel_email', 'contato@bellevue.com.br', '2026-03-30 21:53:07'),
	(5, 'hotel_cnpj', '00.000.000/0001-00', '2026-03-30 21:53:07');

-- Copiando dados para a tabela hotel_system.hospedagens: ~2 rows (aproximadamente)
INSERT IGNORE INTO `hospedagens` (`id`, `reserva_id`, `hospede_id`, `quarto_id`, `checkin`, `checkout`, `total_diarias`, `valor_total`, `status`, `criado_em`) VALUES
	(1, NULL, 1, 1, '2026-03-30 21:56:02', '2026-03-30 22:02:57', 1, 150.00, 'finalizado', '2026-03-30 21:56:02'),
	(2, NULL, 1, 1, '2026-03-31 00:43:47', '2026-03-31 00:43:59', 1, 150.00, 'finalizado', '2026-03-31 00:43:47');

-- Copiando dados para a tabela hotel_system.hospedes: ~0 rows (aproximadamente)
INSERT IGNORE INTO `hospedes` (`id`, `nome`, `cpf`, `telefone`, `email`, `criado_em`) VALUES
	(1, 'Ian Leandro Cardoso Formiga', '04426330173', '63992863557', 'formigaian@gmail.com', '2026-03-30 21:55:05');

-- Copiando dados para a tabela hotel_system.pagamentos: ~2 rows (aproximadamente)
INSERT IGNORE INTO `pagamentos` (`id`, `hospedagem_id`, `valor`, `forma_pagamento`, `status`, `data_pagamento`, `observacoes`, `criado_em`) VALUES
	(1, 1, 150.00, 'pix', 'pago', '2026-03-30 22:03:05', '', '2026-03-30 22:02:57'),
	(2, 2, 150.00, 'dinheiro', 'pago', '2026-03-31 00:44:08', '', '2026-03-31 00:43:59');

-- Copiando dados para a tabela hotel_system.quartos: ~6 rows (aproximadamente)
INSERT IGNORE INTO `quartos` (`id`, `numero`, `tipo`, `diaria`, `status`, `descricao`, `criado_em`) VALUES
	(1, '101', 'simples', 150.00, 'disponivel', 'Quarto simples com cama de solteiro', '2026-03-30 21:53:07'),
	(2, '102', 'simples', 150.00, 'disponivel', 'Quarto simples com cama de solteiro', '2026-03-30 21:53:07'),
	(3, '201', 'casal', 250.00, 'disponivel', 'Quarto casal com cama queen size', '2026-03-30 21:53:07'),
	(4, '202', 'casal', 250.00, 'disponivel', 'Quarto casal com cama queen size', '2026-03-30 21:53:07'),
	(5, '301', 'luxo', 450.00, 'disponivel', 'Suíte luxo com vista panorâmica', '2026-03-30 21:53:07'),
	(6, '302', 'luxo', 450.00, 'manutencao', 'Suíte luxo em manutenção', '2026-03-30 21:53:07');

-- Copiando dados para a tabela hotel_system.reservas: ~2 rows (aproximadamente)
INSERT IGNORE INTO `reservas` (`id`, `hospede_id`, `quarto_id`, `data_entrada`, `data_saida`, `status`, `observacoes`, `criado_em`) VALUES
	(1, 1, 1, '2026-03-30', '2026-03-31', 'confirmado', '', '2026-03-30 21:55:46'),
	(2, 1, 5, '2026-04-01', '2026-04-02', 'reservado', '', '2026-03-31 00:34:21');

-- Copiando dados para a tabela hotel_system.usuarios: ~0 rows (aproximadamente)
INSERT IGNORE INTO `usuarios` (`id`, `nome`, `email`, `senha`, `criado_em`) VALUES
	(1, 'Administrador', 'admin@hotel.com', '$2y$10$QGjaa2652n8FxO6pQt35geqHAojNOEgjXaXPMKW52sBsUZdW9jXl.', '2026-03-30 21:53:07');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
